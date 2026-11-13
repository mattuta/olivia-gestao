<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Custo por unidade base de cada compra de um insumo, em ordem, com a variação sobre a compra anterior.
 * Mesma regra da última compra: ordem por data e id; itens da mesma compra somados (Σ preço ÷ Σ quantidade).
 */
final class HistoricoCusto
{
    public const ESCALA_VARIACAO = 6;

    /**
     * @param  iterable<CompraRegistrada>  $compras
     * @return list<PontoHistorico>
     */
    public static function porCompra(iterable $compras): array
    {
        $grupos = [];

        foreach ($compras as $compra) {
            $chave = $compra->data.'|'.str_pad((string) $compra->compraId, 20, '0', STR_PAD_LEFT);
            $grupo = $grupos[$chave] ?? ['compra' => $compra, 'preco' => BigDecimal::zero(), 'quantidade' => BigDecimal::zero()];

            $grupos[$chave] = [
                'compra' => $grupo['compra'],
                'preco' => $grupo['preco']->plus($compra->precoTotal),
                'quantidade' => $grupo['quantidade']->plus($compra->quantidadeTotalBase),
            ];
        }

        ksort($grupos, SORT_STRING);

        $pontos = [];
        $anterior = null;

        foreach ($grupos as $grupo) {
            if (! $grupo['quantidade']->isPositive()) {
                continue;
            }

            $custo = $grupo['preco']->dividedBy($grupo['quantidade'], CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);

            $pontos[] = new PontoHistorico(
                compraId: $grupo['compra']->compraId,
                data: $grupo['compra']->data,
                quantidadeBase: $grupo['quantidade'],
                precoTotal: $grupo['preco'],
                custoUnitario: $custo,
                custoAnterior: $anterior,
                variacao: self::variacao($anterior, $custo),
            );

            $anterior = $custo;
        }

        return $pontos;
    }

    /** (novo − anterior) ÷ anterior; sem anterior (ou anterior zero) não há variação. */
    public static function variacao(BigDecimal|string|null $anterior, BigDecimal|string $novo): ?BigDecimal
    {
        if ($anterior === null || ! BigDecimal::of($anterior)->isPositive()) {
            return null;
        }

        return BigDecimal::of($novo)->minus($anterior)->dividedBy($anterior, self::ESCALA_VARIACAO, RoundingMode::HalfUp);
    }
}
