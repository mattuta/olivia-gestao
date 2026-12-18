<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Vendas pagas do dia → dados do fechamento (seção 15.5): pagamento por meio, faturamento,
 * nº de vendas (só total > 0: cortesia não é atendimento) e quantidade vendida por produto,
 * com o combo explodido pela composição gravada na venda.
 */
final class ConsolidadorDia
{
    /**
     * @param  list<DadosVendaDia>  $vendas
     */
    public static function consolidar(array $vendas): ResultadoDia
    {
        $pagamentos = [];
        $quantidades = [];
        $numVendas = 0;

        foreach ($vendas as $venda) {
            if ($venda->status !== StatusVenda::Paga) {
                continue;
            }

            if (BigDecimal::of($venda->total)->isPositive()) {
                $numVendas++;
            }

            foreach ($venda->pagamentos as $meio => $valor) {
                $pagamentos[$meio] = ($pagamentos[$meio] ?? BigDecimal::zero()->toScale(2))->plus($valor);
            }

            foreach ($venda->itens as $item) {
                if ($item->avulso) {
                    continue;
                }

                $porProduto = $item->ehCombo() ? $item->composicao : [$item->produtoId => '1'];

                foreach ($porProduto as $produto => $quantidade) {
                    $quantidades[$produto] = ($quantidades[$produto] ?? BigDecimal::zero())
                        ->plus(BigDecimal::of($item->quantidade)->multipliedBy($quantidade));
                }
            }
        }

        ksort($pagamentos);
        ksort($quantidades);

        return new ResultadoDia(
            pagamentos: $pagamentos,
            faturamento: BigDecimal::sum(BigDecimal::zero()->toScale(2), ...array_values($pagamentos)),
            numVendas: $numVendas,
            vendas: array_map(fn (BigDecimal $qtd) => $qtd->toScale(3, RoundingMode::HalfUp), $quantidades),
        );
    }
}
