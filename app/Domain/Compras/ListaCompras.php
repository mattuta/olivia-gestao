<?php

namespace App\Domain\Compras;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Lista de compras com quantidades (fase 17), sobre os coeficientes por unidade do ExplosorFicha:
 *
 * necessário  = Σ quantidade_produto × consumo por unidade                     (3 casas, HALF_UP)
 * a comprar   = max(0, necessário − max(0, saldo))                              (sem saldo: = necessário)
 * embalagens  = ⌈a comprar ÷ conteúdo da embalagem de compra⌉
 * custo       = embalagens × conteúdo × custo unitário (sem embalagem: a comprar × custo)   (2 casas)
 */
final class ListaCompras
{
    /**
     * @param  array<int|string, string>  $quantidades  produto_id → quantidade a vender no período
     * @param  array<int|string, array<int|string, BigDecimal>>  $coeficientes  produto_id → insumo_id → consumo por unidade
     * @param  ?array<int|string, string>  $saldos  insumo_id → saldo esperado; null = não descontar o estoque
     * @param  array<int|string, ?string>  $conteudos  insumo_id → conteúdo base da embalagem de compra (null = sem)
     * @param  array<int|string, ?string>  $custos  insumo_id → custo por unidade base (null = sem custo)
     * @return array<int|string, LinhaListaCompras> só os insumos com necessário > 0
     */
    public static function calcular(array $quantidades, array $coeficientes, ?array $saldos, array $conteudos, array $custos): array
    {
        $necessario = [];

        foreach ($quantidades as $produtoId => $quantidade) {
            $quantidade = BigDecimal::of($quantidade);
            if (! $quantidade->isPositive()) {
                continue;
            }

            foreach ($coeficientes[$produtoId] ?? [] as $insumoId => $porUnidade) {
                $necessario[$insumoId] = ($necessario[$insumoId] ?? BigDecimal::zero())->plus($porUnidade->multipliedBy($quantidade));
            }
        }

        $linhas = [];

        foreach ($necessario as $insumoId => $quantidade) {
            $quantidade = $quantidade->toScale(3, RoundingMode::HalfUp);
            if (! $quantidade->isPositive()) {
                continue;
            }

            $saldo = $saldos === null ? null : BigDecimal::of($saldos[$insumoId] ?? '0');
            $aComprar = $saldo === null ? $quantidade : BigDecimal::max(BigDecimal::zero(), $quantidade->minus(BigDecimal::max(BigDecimal::zero(), $saldo)));

            $conteudo = isset($conteudos[$insumoId]) && BigDecimal::of($conteudos[$insumoId])->isPositive() ? BigDecimal::of($conteudos[$insumoId]) : null;
            $embalagens = $conteudo ? $aComprar->dividedBy($conteudo, 0, RoundingMode::Up)->toInt() : null;
            $comprado = $conteudo?->multipliedBy($embalagens);

            $custo = isset($custos[$insumoId])
                ? ($comprado ?? $aComprar)->multipliedBy($custos[$insumoId])->toScale(2, RoundingMode::HalfUp)
                : null;

            $linhas[$insumoId] = new LinhaListaCompras(
                insumoId: $insumoId,
                necessario: $quantidade,
                saldo: $saldo,
                aComprar: $aComprar,
                embalagens: $embalagens,
                comprado: $comprado,
                sobra: $comprado?->minus($aComprar),
                custo: $custo,
            );
        }

        return $linhas;
    }

    /**
     * Quantidade de um produto para N dias pela média do histórico, arredondada para cima (vende-se por unidade).
     *
     * @param  string  $consumido  total consumido no histórico (vendido + perdas)
     * @param  int  $fechamentos  dias com fechamento no histórico (0 = sem histórico → 0)
     */
    public static function quantidadePelaMedia(string $consumido, int $fechamentos, int $dias): int
    {
        if ($fechamentos <= 0 || $dias <= 0) {
            return 0;
        }

        return BigDecimal::of($consumido)->multipliedBy($dias)->dividedBy($fechamentos, 0, RoundingMode::Up)->toInt();
    }
}
