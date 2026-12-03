<?php

namespace App\Services;

use App\Domain\Vendas\CalculadoraVenda;
use App\Domain\Vendas\MapaSalao;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Models\Caixa;
use App\Models\Mesa;
use App\Models\Venda;
use App\Models\VendaItem;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Conta da mesa (fase 19c, seção 15.6): venda `aberta` com o número da mesa, lançada aos poucos
 * e paga em partes (iguais, por itens ou de uma vez). Fecha quando a soma dos pagamentos bate com o total.
 * Sem taxa de serviço. Só a venda paga entra no fechamento do dia.
 */
class MesaService
{
    public function __construct(private VendaService $vendas) {}

    /** @return Collection<int, Venda> contas abertas, da mais antiga para a mais nova */
    public function abertas(): Collection
    {
        return Venda::query()
            ->where('status', StatusVenda::Aberta)
            ->whereNotNull('mesa')
            ->with(['itens.produto', 'itens.combo', 'pagamentos'])
            ->orderBy('created_at')
            ->get();
    }

    public function abrir(Caixa $caixa, string $mesa): Venda
    {
        if (! $caixa->estaAberto()) {
            throw VendaInvalida::caixaFechado();
        }

        $mesa = $this->normalizar($mesa);

        return DB::transaction(function () use ($caixa, $mesa) {
            $this->garantirLivre($mesa);

            // a reserva da mesa do mapa acaba quando a conta abre
            Mesa::query()->doNumero($mesa)->whereNotNull('reserva_em')
                ->each(fn (Mesa $cadastro) => $cadastro->update(['reserva_nome' => null, 'reserva_em' => null, 'reserva_obs' => null]));

            return Venda::create([
                'caixa_id' => $caixa->id,
                'numero' => $this->vendas->proximoNumero(),
                'mesa' => $mesa,
                'status' => StatusVenda::Aberta,
                'subtotal' => '0',
                'desconto' => '0',
                'total' => '0',
                'user_id' => auth()->id(),
            ]);
        });
    }

    /**
     * Lança itens na conta (preço e custo do cadastro na hora do lançamento).
     *
     * @param  list<array<string, mixed>>  $carrinho
     */
    public function lancar(Venda $conta, array $carrinho): Venda
    {
        $this->garantirAberta($conta);
        $linhas = $this->vendas->calcular($carrinho)->linhas;

        return DB::transaction(function () use ($conta, $carrinho, $linhas) {
            $this->vendas->gravarItens($conta, $carrinho, $linhas, (int) $conta->itens()->max('ordem') + 1);

            return $this->recalcular($conta, conferirLimite: true);
        });
    }

    public function removerItem(VendaItem $item): Venda
    {
        $conta = $item->venda;
        $this->garantirAberta($conta);

        if ($item->pago_em !== null) {
            throw VendaInvalida::itemJaPago();
        }

        return DB::transaction(function () use ($conta, $item) {
            $item->delete();

            return $this->recalcular($conta);
        });
    }

    /** Desconto da conta em R$ (rateado pelos itens). Só antes do primeiro pagamento. */
    public function definirDesconto(Venda $conta, string $desconto): Venda
    {
        $this->garantirAberta($conta);

        if ($conta->pagamentos()->exists()) {
            throw VendaInvalida::descontoComPagamento();
        }

        // acima do limite do colaborador, o recálculo recusa e o desconto volta ao que era
        return DB::transaction(function () use ($conta, $desconto) {
            $conta->update(['desconto' => BigDecimal::of($desconto)->toScale(2)]);

            return $this->recalcular($conta, conferirLimite: true);
        });
    }

    /**
     * Recebe uma parte da conta. Com itens, a parte é a soma deles (e eles ficam pagos);
     * sem itens, é o valor informado (ou tudo o que falta).
     *
     * @param  list<array{meio_pagamento_id: int, valor: string, valor_recebido?: ?string}>  $pagamentos
     * @param  list<int>  $itens
     * @return array{conta: Venda, troco: BigDecimal, quitada: bool}
     */
    public function receber(Venda $conta, array $pagamentos, ?string $valor = null, array $itens = []): array
    {
        $this->garantirAberta($conta);

        if (! $conta->caixa->estaAberto()) {
            throw VendaInvalida::caixaFechado();
        }

        $conta->load(['itens', 'pagamentos']);
        $restante = $conta->restante();

        if ($itens !== []) {
            $escolhidos = $conta->itens->whereIn('id', $itens);

            if ($escolhidos->contains(fn (VendaItem $item) => $item->pago_em !== null)) {
                throw VendaInvalida::itemJaPago();
            }

            $parte = BigDecimal::sum(BigDecimal::zero()->toScale(2), ...$escolhidos->pluck('valor')->map(fn ($v) => (string) $v)->all());
        } else {
            $parte = $valor === null || $valor === '' ? $restante : BigDecimal::of($valor)->toScale(2);
        }

        if (! $parte->isPositive() || $parte->isGreaterThan($restante)) {
            throw VendaInvalida::parteInvalida((string) $restante);
        }

        $dados = $this->vendas->dadosPagamentos($pagamentos);
        $troco = CalculadoraVenda::troco((string) $parte, $dados);
        $quitada = $parte->isEqualTo($restante);

        DB::transaction(function () use ($conta, $dados, $itens, $quitada) {
            $this->vendas->gravarPagamentos($conta, $dados);

            // pagou tudo o que faltava: os itens restantes também ficam pagos
            $conta->itens()->whereNull('pago_em')
                ->when(! $quitada, fn ($query) => $query->whereIn('id', $itens === [] ? [0] : $itens))
                ->update(['pago_em' => now()]);

            if ($quitada) {
                $conta->update(['status' => StatusVenda::Paga, 'pago_em' => now()]);
            }
        });

        return ['conta' => $conta->refresh(), 'troco' => $troco, 'quitada' => $quitada];
    }

    /** Troca o número da mesa (a mesa de destino precisa estar livre; senão, junte as contas). */
    public function transferir(Venda $conta, string $mesa): Venda
    {
        $this->garantirAberta($conta);
        $mesa = $this->normalizar($mesa);

        return DB::transaction(function () use ($conta, $mesa) {
            $this->garantirLivre($mesa, exceto: $conta);
            $conta->update(['mesa' => $mesa]);

            return $conta;
        });
    }

    /** Junta a conta de origem na de destino: itens e pagamentos vão para o destino; a origem fica cancelada. */
    public function juntar(Venda $origem, Venda $destino): Venda
    {
        $this->garantirAberta($origem);
        $this->garantirAberta($destino);

        if ($origem->is($destino)) {
            throw VendaInvalida::mesaFechada();
        }

        return DB::transaction(function () use ($origem, $destino) {
            $ordem = (int) $destino->itens()->max('ordem') + 1;

            foreach ($origem->itens()->orderBy('ordem')->get() as $item) {
                $item->update(['venda_id' => $destino->id, 'ordem' => $ordem++]);
            }

            $origem->pagamentos()->update(['venda_id' => $destino->id]);
            $origem->update([
                'status' => StatusVenda::Cancelada,
                'motivo_cancelamento' => "Juntada na mesa {$destino->mesa}",
                'cancelada_por_id' => auth()->id(),
                'subtotal' => '0',
                'total' => '0',
            ]);

            return $this->recalcular($destino);
        });
    }

    /** Refaz o rateio do desconto da conta e o total a partir dos itens gravados (preços da hora do lançamento). */
    public function recalcular(Venda $conta, bool $conferirLimite = false): Venda
    {
        $conta->load(['itens.produto', 'itens.combo', 'pagamentos']);

        if ($conta->itens->isEmpty()) {
            $conta->update(['subtotal' => '0', 'desconto' => '0', 'total' => '0']);

            return $conta;
        }

        $resultado = CalculadoraVenda::calcular($conta->itens->map(fn (VendaItem $item) => $item->paraDados())->all(), (string) $conta->desconto);

        if ($conferirLimite) {
            $this->vendas->conferirLimiteDesconto($resultado);
        }

        if ($resultado->total->isLessThan($conta->pago())) {
            throw VendaInvalida::totalAbaixoDoPago();
        }

        foreach ($conta->itens as $indice => $item) {
            $linha = $resultado->linhas[$indice];
            $item->update(['desconto_rateado' => (string) $linha->descontoRateado, 'valor' => (string) $linha->valor]);
        }

        $conta->update(['subtotal' => (string) $resultado->subtotal, 'total' => (string) $resultado->total]);

        return $conta;
    }

    private function normalizar(string $mesa): string
    {
        return MapaSalao::normalizarNumero($mesa);
    }

    private function garantirLivre(string $mesa, ?Venda $exceto = null): void
    {
        $ocupada = Venda::query()
            ->where('status', StatusVenda::Aberta)
            ->whereRaw('lower(mesa) = ?', [mb_strtolower($mesa)])
            ->when($exceto, fn ($query) => $query->whereKeyNot($exceto->id))
            ->lockForUpdate()
            ->exists();

        if ($ocupada) {
            throw VendaInvalida::mesaJaAberta($mesa);
        }
    }

    private function garantirAberta(Venda $conta): void
    {
        if ($conta->status !== StatusVenda::Aberta) {
            throw VendaInvalida::mesaFechada();
        }
    }

    /** "há 35 min", "há 1 h 05" — tempo desde a abertura da mesa. */
    public static function tempoAberta(Venda $conta): string
    {
        $minutos = (int) $conta->created_at->diffInMinutes(now());

        return $minutos < 60 ? "há {$minutos} min" : 'há '.intdiv($minutos, 60).' h '.str_pad((string) ($minutos % 60), 2, '0', STR_PAD_LEFT);
    }

    /** Resumo para o mapa: itens (quantidade somada), total, pago e restante. */
    public static function resumo(Venda $conta): array
    {
        return [
            'itens' => Formato::quantidade(BigDecimal::sum(BigDecimal::zero(), ...$conta->itens->pluck('quantidade')->map(fn ($q) => (string) $q)->all())),
            'total' => $conta->total,
            'pago' => $conta->pago(),
            'restante' => $conta->restante(),
        ];
    }
}
