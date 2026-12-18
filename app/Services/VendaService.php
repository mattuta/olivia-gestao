<?php

namespace App\Services;

use App\Domain\Vendas\CalculadoraVenda;
use App\Domain\Vendas\DadosItemVenda;
use App\Domain\Vendas\DadosPagamento;
use App\Domain\Vendas\LinhaVenda;
use App\Domain\Vendas\ResultadoVenda;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Models\Caixa;
use App\Models\Combo;
use App\Models\ComboItem;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Models\Venda;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

/**
 * Ponte da venda do PDV com o banco. Os preços vêm sempre do cadastro (nunca da tela), menos o do item avulso;
 * as contas ficam em `App\Domain\Vendas\CalculadoraVenda`.
 *
 * Item do carrinho: ['tipo' => 'produto'|'combo'|'avulso', 'id' => int, 'quantidade' => string, 'desconto' => string, 'observacao' => ?string].
 * O avulso tem 'id' 0 e traz 'descricao' e 'preco' digitados na hora.
 */
class VendaService
{
    public const PRODUTO = 'produto';

    public const COMBO = 'combo';

    public const AVULSO = 'avulso';

    /**
     * Carrinho calculado com os preços vigentes (prévia da tela e base do registro).
     *
     * @param  list<array<string, mixed>>  $carrinho
     */
    public function calcular(array $carrinho, string $descontoVenda = '0'): ResultadoVenda
    {
        return CalculadoraVenda::calcular($this->itens($carrinho), $descontoVenda);
    }

    /**
     * Registra a venda paga no caixa aberto.
     *
     * @param  list<array<string, mixed>>  $carrinho
     * @param  list<array{meio_pagamento_id: int, valor: string, valor_recebido?: ?string}>  $pagamentos
     * @return array{venda: Venda, troco: BigDecimal}
     */
    public function registrar(Caixa $caixa, array $carrinho, string $descontoVenda, array $pagamentos): array
    {
        if (! $caixa->estaAberto()) {
            throw VendaInvalida::caixaFechado();
        }

        $resultado = $this->calcular($carrinho, $descontoVenda);
        $this->conferirLimiteDesconto($resultado);
        $dadosPagamentos = $this->dadosPagamentos($pagamentos);

        $troco = CalculadoraVenda::troco((string) $resultado->total, $dadosPagamentos);

        $venda = DB::transaction(function () use ($caixa, $carrinho, $resultado, $dadosPagamentos) {
            $venda = Venda::create([
                'caixa_id' => $caixa->id,
                'numero' => $this->proximoNumero(),
                'status' => StatusVenda::Paga,
                'subtotal' => (string) $resultado->subtotal,
                'desconto' => (string) $resultado->descontoVenda,
                'total' => (string) $resultado->total,
                'user_id' => auth()->id(),
                'pago_em' => now(),
            ]);

            $this->gravarItens($venda, $carrinho, $resultado->linhas);
            $this->gravarPagamentos($venda, $dadosPagamentos);

            return $venda;
        });

        return ['venda' => $venda, 'troco' => $troco];
    }

    /**
     * Itens do carrinho gravados na venda, com cópia do preço, do custo e (no combo) da composição.
     *
     * @param  list<array<string, mixed>>  $carrinho
     * @param  list<LinhaVenda>  $linhas  o carrinho calculado (mesma ordem)
     */
    public function gravarItens(Venda $venda, array $carrinho, array $linhas, int $ordemInicial = 0): void
    {
        foreach ($linhas as $indice => $linha) {
            $item = $carrinho[$indice];
            $ehCombo = $item['tipo'] === self::COMBO;
            $ehAvulso = $item['tipo'] === self::AVULSO;

            $venda->itens()->create([
                'produto_id' => $ehCombo || $ehAvulso ? null : $item['id'],
                'combo_id' => $ehCombo ? $item['id'] : null,
                'descricao' => $ehAvulso ? $linha->item->nome : null,
                'quantidade' => $linha->item->quantidade,
                'preco_unitario' => $linha->item->precoUnitario,
                'desconto' => (string) BigDecimal::of($linha->item->desconto)->toScale(2),
                'desconto_rateado' => (string) $linha->descontoRateado,
                'valor' => (string) $linha->valor,
                'custo_unitario' => $this->custoUnitario($item),
                'composicao' => $ehCombo
                    ? array_map(fn ($produto, $quantidade) => ['produto_id' => $produto, 'quantidade' => $quantidade], array_keys($linha->item->composicao), $linha->item->composicao)
                    : null,
                'observacao' => blank($item['observacao'] ?? null) ? null : $item['observacao'],
                'ordem' => $ordemInicial + $indice,
            ]);
        }
    }

    /**
     * @param  list<DadosPagamento>  $pagamentos
     */
    public function gravarPagamentos(Venda $venda, array $pagamentos): void
    {
        foreach ($pagamentos as $pagamento) {
            $venda->pagamentos()->create([
                'meio_pagamento_id' => $pagamento->meioPagamentoId,
                'valor' => $pagamento->valor,
                'valor_recebido' => $pagamento->dinheiro ? $pagamento->valorRecebido : null,
            ]);
        }
    }

    /**
     * Pagamentos digitados na tela, com o meio dinheiro marcado (só ele dá troco).
     *
     * @param  list<array{meio_pagamento_id: int, valor: string, valor_recebido?: ?string}>  $pagamentos
     * @return list<DadosPagamento>
     */
    public function dadosPagamentos(array $pagamentos): array
    {
        $meioDinheiro = (int) Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID);

        return array_map(fn (array $pagamento) => new DadosPagamento(
            meioPagamentoId: (int) $pagamento['meio_pagamento_id'],
            valor: (string) $pagamento['valor'],
            dinheiro: (int) $pagamento['meio_pagamento_id'] === $meioDinheiro,
            valorRecebido: blank($pagamento['valor_recebido'] ?? null) ? null : (string) $pagamento['valor_recebido'],
        ), $pagamentos);
    }

    /** Colaborador não dá desconto acima do limite da configuração (dono pode). */
    public function conferirLimiteDesconto(ResultadoVenda $resultado): void
    {
        $limite = (string) Configuracao::valor(Configuracao::PDV_DESCONTO_MAX_COLABORADOR);

        if (! auth()->user()?->ehDono() && CalculadoraVenda::excedeLimiteDesconto($resultado, $limite)) {
            throw VendaInvalida::descontoAcimaDoLimite(Formato::percentual($limite));
        }
    }

    /** Número sequencial do dia (recomeça a cada dia). */
    public function proximoNumero(): int
    {
        return (int) Venda::query()->whereDate('created_at', today())->max('numero') + 1;
    }

    /** Cancela uma venda paga do caixa aberto (só o dono). */
    public function cancelar(Venda $venda, string $motivo): Venda
    {
        if (! auth()->user()?->ehDono()) {
            throw VendaInvalida::cancelamentoSoDono();
        }

        if (blank($motivo)) {
            throw VendaInvalida::cancelamentoSemMotivo();
        }

        if ($venda->status === StatusVenda::Cancelada) {
            throw VendaInvalida::vendaJaCancelada();
        }

        if (! $venda->caixa->estaAberto()) {
            throw VendaInvalida::cancelamentoCaixaFechado();
        }

        $venda->update([
            'status' => StatusVenda::Cancelada,
            'motivo_cancelamento' => trim($motivo),
            'cancelada_por_id' => auth()->id(),
        ]);

        return $venda;
    }

    /**
     * @param  list<array<string, mixed>>  $carrinho
     * @return list<DadosItemVenda>
     */
    private function itens(array $carrinho): array
    {
        $produtos = Produto::query()
            ->whereIn('id', array_column(array_filter($carrinho, fn ($item) => $item['tipo'] === self::PRODUTO), 'id'))
            ->get()->keyBy('id');
        $combos = Combo::query()->with('itens')
            ->whereIn('id', array_column(array_filter($carrinho, fn ($item) => $item['tipo'] === self::COMBO), 'id'))
            ->get()->keyBy('id');

        return array_map(function (array $item) use ($produtos, $combos) {
            if ($item['tipo'] === self::AVULSO) {
                return self::itemAvulso($item);
            }

            $cadastro = $item['tipo'] === self::COMBO ? $combos->get($item['id']) : $produtos->get($item['id']);

            if ($cadastro === null || ! $cadastro->ativo || ! BigDecimal::of($cadastro->preco_venda ?? '0')->isPositive()) {
                throw VendaInvalida::itemIndisponivel();
            }

            return new DadosItemVenda(
                nome: $cadastro->nome,
                quantidade: (string) $item['quantidade'],
                precoUnitario: (string) $cadastro->preco_venda,
                desconto: blank($item['desconto'] ?? null) ? '0' : (string) $item['desconto'],
                produtoId: $cadastro instanceof Produto ? $cadastro->id : null,
                composicao: $cadastro instanceof Combo
                    ? $cadastro->itens->mapWithKeys(fn (ComboItem $linha) => [$linha->produto_id => (string) $linha->quantidade])->all()
                    : [],
            );
        }, array_values($carrinho));
    }

    /** Item avulso: descrição e preço digitados; sem ficha. */
    private static function itemAvulso(array $item): DadosItemVenda
    {
        $descricao = trim(preg_replace('/\s+/', ' ', (string) ($item['descricao'] ?? '')));
        $preco = $item['preco'] ?? null;

        if ($descricao === '' || mb_strlen($descricao) > 60 || ! is_numeric($preco) || ! BigDecimal::of($preco)->isPositive()) {
            throw VendaInvalida::avulsoInvalido();
        }

        return new DadosItemVenda(
            nome: $descricao,
            quantidade: (string) $item['quantidade'],
            precoUnitario: (string) BigDecimal::of($preco)->toScale(2, RoundingMode::HalfUp),
            desconto: blank($item['desconto'] ?? null) ? '0' : (string) $item['desconto'],
            avulso: true,
        );
    }

    /** Cópia do custo na hora da venda (null = custo incompleto; o avulso não tem ficha). */
    private function custoUnitario(array $item): ?string
    {
        if ($item['tipo'] === self::AVULSO) {
            return null;
        }

        if ($item['tipo'] === self::COMBO) {
            $combo = Combo::with('itens.produto')->find($item['id'])->calcular();

            return $combo->incompleto ? null : (string) $combo->custo;
        }

        $produto = Produto::find($item['id']);

        return $produto->custo_incompleto ? null : (string) $produto->custo_unitario;
    }
}
