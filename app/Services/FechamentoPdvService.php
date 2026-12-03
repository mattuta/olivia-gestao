<?php

namespace App\Services;

use App\Domain\Vendas\ConsolidadorDia;
use App\Domain\Vendas\ResultadoDia;
use App\Models\Caixa;
use App\Models\FechamentoDiario;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Models\Venda;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * O único ponto de contato do PDV com o resto do sistema (seção 15.5): as vendas pagas dos caixas
 * fechados de um dia viram o fechamento do dia, gravado pelos mesmos models do fechamento digitado
 * (período automático do mês, metas, estoque e registro de ações seguem iguais).
 * Fechamento que já existe só é substituído com confirmação; sobras, horas e observações ficam.
 */
class FechamentoPdvService
{
    /** Vendas pagas dos caixas fechados do dia, consolidadas. */
    public function consolidar(string $data): ResultadoDia
    {
        $vendas = Venda::query()
            ->whereIn('caixa_id', $this->caixasFechados($data)->pluck('id'))
            ->with(['itens', 'pagamentos'])
            ->get();

        return ConsolidadorDia::consolidar($vendas->map(fn (Venda $venda) => $venda->paraDadosDia())->all());
    }

    /**
     * Depois de fechar um caixa: sem fechamento no dia, cria; com fechamento, deixa pendente de confirmação.
     *
     * @return array{fechamento: ?FechamentoDiario, pendente: bool}
     */
    public function aoFecharCaixa(Caixa $caixa): array
    {
        $data = $caixa->aberto_em->toDateString();
        $existente = FechamentoDiario::query()->whereDate('data', $data)->first();

        // já gerado pelo PDV e ninguém mexeu: atualiza direto (ex.: segundo caixa do dia)
        if ($existente === null || $this->estaComoOPdvGerou($existente)) {
            return ['fechamento' => $this->aplicar($data), 'pendente' => false];
        }

        return ['fechamento' => $existente, 'pendente' => true];
    }

    /** Grava o fechamento do dia com o que o PDV vendeu (cria ou substitui pagamentos, vendas, faturamento e nº de vendas). */
    public function aplicar(string $data): FechamentoDiario
    {
        $dia = $this->consolidar($data);
        $caixas = $this->caixasFechados($data);

        return DB::transaction(function () use ($data, $dia, $caixas) {
            $fechamento = FechamentoDiario::query()->whereDate('data', $data)->first();

            if ($fechamento === null) {
                $fechamento = FechamentoDiario::create([
                    'data' => $data,
                    'faturamento_total' => (string) $dia->faturamento,
                    'num_vendas' => $dia->numVendas,
                    'horas_abertas' => $this->horasAbertas($caixas),
                    'observacoes' => 'Lançado pelo PDV ao fechar o caixa.',
                ]);
            } else {
                $fechamento->update([
                    'faturamento_total' => (string) $dia->faturamento,
                    'num_vendas' => $dia->numVendas,
                ]);
            }

            // como no formulário: uma linha por meio ativo (0 quando não houve) e pelos meios usados no dia
            $fechamento->pagamentos()->get()->each->delete();
            $meios = MeioPagamento::query()->where('ativo', true)->pluck('id')->merge(array_keys($dia->pagamentos))->unique();

            foreach ($meios as $meio) {
                $fechamento->pagamentos()->create([
                    'meio_pagamento_id' => $meio,
                    'valor' => (string) ($dia->pagamentos[$meio] ?? BigDecimal::zero()->toScale(2)),
                ]);
            }

            $fechamento->vendas()->get()->each->delete();

            foreach ($dia->vendas as $produto => $quantidade) {
                $fechamento->vendas()->create(['produto_id' => $produto, 'quantidade' => (string) $quantidade]);
            }

            Caixa::query()->whereKey($caixas->pluck('id'))->update(['fechamento_diario_id' => $fechamento->id]);

            return $fechamento;
        });
    }

    /** Mantém o fechamento como está e só marca os caixas do dia como resolvidos. */
    public function manter(string $data): void
    {
        $fechamento = FechamentoDiario::query()->whereDate('data', $data)->firstOrFail();

        Caixa::query()->whereKey($this->caixasFechados($data)->pluck('id'))->update(['fechamento_diario_id' => $fechamento->id]);
    }

    /**
     * Dias com caixa fechado esperando decidir o fechamento que já existia.
     *
     * @return list<string> datas Y-m-d
     */
    public function pendentes(): array
    {
        return Caixa::query()
            ->whereNotNull('fechado_em')
            ->whereNull('fechamento_diario_id')
            ->orderBy('aberto_em')
            ->get()
            ->map(fn (Caixa $caixa) => $caixa->aberto_em->toDateString())
            ->unique()
            // fechamento excluído depois: a decisão foi de quem excluiu, não pergunta de novo
            ->filter(fn (string $data) => FechamentoDiario::query()->whereDate('data', $data)->exists())
            ->values()
            ->all();
    }

    /**
     * Fechamento atual × o que o PDV lançaria, linha a linha (só o que difere).
     *
     * @return list<array{campo: string, atual: string, pdv: string}>
     */
    public function diferencas(string $data): array
    {
        $fechamento = FechamentoDiario::query()->whereDate('data', $data)->with(['pagamentos.meioPagamento', 'vendas'])->first();
        $dia = $this->consolidar($data);
        $linhas = [];

        $comparar = function (string $campo, ?string $atual, ?string $pdv, callable $formato) use (&$linhas) {
            $a = BigDecimal::of($atual ?? '0');
            $p = BigDecimal::of($pdv ?? '0');

            if (! $a->isEqualTo($p)) {
                $linhas[] = ['campo' => $campo, 'atual' => $formato($a), 'pdv' => $formato($p)];
            }
        };
        $moeda = fn (BigDecimal $valor) => Formato::moeda($valor);
        $qtd = fn (BigDecimal $valor) => Formato::quantidade($valor);

        $comparar('Faturamento', $fechamento?->faturamento_total, (string) $dia->faturamento, $moeda);
        $comparar('Atendimentos', (string) ($fechamento?->num_vendas ?? 0), (string) $dia->numVendas, fn (BigDecimal $v) => (string) $v);

        $atuais = $fechamento?->pagamentos->mapWithKeys(fn ($p) => [$p->meio_pagamento_id => (string) $p->valor]) ?? collect();
        $nomes = MeioPagamento::query()->pluck('nome', 'id');

        foreach ($atuais->keys()->merge(array_keys($dia->pagamentos))->unique()->sort() as $meio) {
            $comparar($nomes[$meio] ?? "Meio {$meio}", $atuais[$meio] ?? null, isset($dia->pagamentos[$meio]) ? (string) $dia->pagamentos[$meio] : null, $moeda);
        }

        $vendidas = $fechamento?->vendas->mapWithKeys(fn ($v) => [$v->produto_id => (string) $v->quantidade]) ?? collect();
        $produtos = Produto::query()->pluck('nome', 'id');

        foreach ($vendidas->keys()->merge(array_keys($dia->vendas))->unique()->sort() as $produto) {
            $comparar('Vendido: '.($produtos[$produto] ?? "produto {$produto}"), $vendidas[$produto] ?? null, isset($dia->vendas[$produto]) ? (string) $dia->vendas[$produto] : null, $qtd);
        }

        return $linhas;
    }

    /** O fechamento ainda tem exatamente o que o PDV gravou nele (pelos caixas já ligados)? */
    private function estaComoOPdvGerou(FechamentoDiario $fechamento): bool
    {
        $ligados = Caixa::query()->where('fechamento_diario_id', $fechamento->id)->pluck('id');

        if ($ligados->isEmpty()) {
            return false;
        }

        $vendas = Venda::query()->whereIn('caixa_id', $ligados)->with(['itens', 'pagamentos'])->get();
        $gerado = ConsolidadorDia::consolidar($vendas->map(fn (Venda $venda) => $venda->paraDadosDia())->all());

        $pagamentos = $fechamento->pagamentos()->get()
            ->filter(fn ($p) => BigDecimal::of($p->valor)->isPositive())
            ->mapWithKeys(fn ($p) => [$p->meio_pagamento_id => (string) BigDecimal::of($p->valor)->toScale(2)])
            ->sortKeys()->all();
        $vendidas = $fechamento->vendas()->get()
            ->mapWithKeys(fn ($v) => [$v->produto_id => (string) BigDecimal::of($v->quantidade)->toScale(3)])
            ->sortKeys()->all();

        return BigDecimal::of($fechamento->faturamento_total)->isEqualTo($gerado->faturamento)
            && (int) $fechamento->num_vendas === $gerado->numVendas
            && $pagamentos === array_map('strval', $gerado->pagamentos)
            && $vendidas === array_map('strval', $gerado->vendas);
    }

    /** @return Collection<int, Caixa> */
    private function caixasFechados(string $data): Collection
    {
        return Caixa::query()->whereNotNull('fechado_em')->whereDate('aberto_em', $data)->get();
    }

    /** Soma do tempo dos caixas do dia, em horas (2 casas). */
    private function horasAbertas(Collection $caixas): ?string
    {
        $minutos = (int) round($caixas->sum(fn (Caixa $caixa) => CarbonImmutable::parse($caixa->aberto_em)->diffInMinutes($caixa->fechado_em)));

        return $minutos > 0 ? (string) BigDecimal::of($minutos)->dividedBy(60, 2, RoundingMode::HalfUp) : null;
    }
}
