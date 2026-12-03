<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Vendas pagas do PDV por hora do pagamento (seção 15.8): atendimentos, faturamento, ticket médio
 * e a média por dia (faturamento da hora ÷ dias do período com venda).
 */
final class VendasPorHora
{
    /**
     * @param  list<array{data: string, hora: int, total: string}>  $vendas  vendas pagas (data Y-m-d, hora 0–23)
     * @return array{dias: int, linhas: list<array{hora: int, vendas: int, faturamento: BigDecimal, ticket: ?BigDecimal, mediaPorDia: BigDecimal}>}
     */
    public static function agrupar(array $vendas): array
    {
        $dias = count(array_unique(array_column($vendas, 'data')));
        $horas = [];

        foreach ($vendas as $venda) {
            $total = BigDecimal::of($venda['total']);
            $linha = $horas[$venda['hora']] ?? ['vendas' => 0, 'faturamento' => BigDecimal::zero()->toScale(2)];

            // cortesia (total 0) não é atendimento, como no fechamento do dia
            $horas[$venda['hora']] = [
                'vendas' => $linha['vendas'] + ($total->isPositive() ? 1 : 0),
                'faturamento' => $linha['faturamento']->plus($total),
            ];
        }

        ksort($horas);
        $linhas = [];

        foreach ($horas as $hora => $linha) {
            $linhas[] = [
                'hora' => $hora,
                'vendas' => $linha['vendas'],
                'faturamento' => $linha['faturamento'],
                'ticket' => $linha['vendas'] > 0 ? $linha['faturamento']->dividedBy($linha['vendas'], 2, RoundingMode::HalfUp) : null,
                'mediaPorDia' => $linha['faturamento']->dividedBy($dias, 2, RoundingMode::HalfUp),
            ];
        }

        return ['dias' => $dias, 'linhas' => $linhas];
    }
}
