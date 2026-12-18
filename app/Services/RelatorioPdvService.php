<?php

namespace App\Services;

use App\Domain\Vendas\CalculadoraCmvPraticado;
use App\Domain\Vendas\DadosItemPraticado;
use App\Domain\Vendas\ResultadoCmvPraticado;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendasPorHora;
use App\Models\Venda;
use App\Models\VendaItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Ponte do relatório do PDV com o banco: vendas pagas entre duas datas (pela data do pagamento).
 */
class RelatorioPdvService
{
    public function cmvPraticado(string $inicio, string $fim): ResultadoCmvPraticado
    {
        $itens = $this->vendasPagas($inicio, $fim)
            ->flatMap(fn (Venda $venda) => $venda->itens)
            ->map(fn (VendaItem $item) => new DadosItemPraticado(
                // avulsos numa linha só: sem ficha, entram sem custo (com o aviso)
                chave: match (true) {
                    $item->ehAvulso() => 'avulso',
                    $item->combo_id !== null => "combo:{$item->combo_id}",
                    default => "produto:{$item->produto_id}",
                },
                nome: $item->ehAvulso() ? 'Itens avulsos (sem ficha)' : $item->nome(),
                quantidade: (string) $item->quantidade,
                precoUnitario: (string) $item->preco_unitario,
                valor: (string) $item->valor,
                custoUnitario: $item->custo_unitario === null ? null : (string) $item->custo_unitario,
            ))
            ->values()
            ->all();

        return CalculadoraCmvPraticado::calcular($itens);
    }

    /** @return array{dias: int, linhas: list<array<string, mixed>>} */
    public function vendasPorHora(string $inicio, string $fim): array
    {
        return VendasPorHora::agrupar($this->vendasPagas($inicio, $fim)
            ->map(fn (Venda $venda) => ['data' => $venda->pago_em->toDateString(), 'hora' => (int) $venda->pago_em->format('G'), 'total' => (string) $venda->total])
            ->values()
            ->all());
    }

    /** @return Collection<int, Venda> */
    private function vendasPagas(string $inicio, string $fim): Collection
    {
        return Venda::query()
            ->where('status', StatusVenda::Paga)
            ->whereBetween('pago_em', [CarbonImmutable::parse($inicio)->startOfDay(), CarbonImmutable::parse($fim)->endOfDay()])
            ->with(['itens.produto', 'itens.combo'])
            ->orderBy('pago_em')
            ->get();
    }
}
