<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * CMV geral (seção 7 de docs/02-dominio-e-calculos.md).
 */
final class CalculadoraCmvGeral
{
    /**
     * CMV teórico do período pelo mix de vendas: Σ(custo × q) ÷ Σ(preço × q).
     * Usa custo e preço vigentes na data do cálculo (MVP).
     *
     * @param  iterable<ItemMix>  $itens
     */
    public static function doMix(iterable $itens, string $taxasVenda = '0'): ResultadoCmvGeral
    {
        $agrupados = [];

        foreach ($itens as $item) {
            $atual = $agrupados[$item->produtoId] ?? null;
            $agrupados[$item->produtoId] = $atual === null
                ? $item
                : new ItemMix($item->produtoId, $item->nome, $item->custoUnitario, $item->precoVenda,
                    (string) BigDecimal::of($atual->quantidade)->plus($item->quantidade));
        }

        $escala = CalculadoraCustoInsumo::ESCALA_CUSTO;
        $linhas = [];

        foreach ($agrupados as $item) {
            $quantidade = BigDecimal::of($item->quantidade);
            $custo = BigDecimal::of($item->custoUnitario);
            $preco = BigDecimal::of($item->precoVenda);
            $custoTotal = $custo->multipliedBy($quantidade)->toScale($escala, RoundingMode::HalfUp);
            $faturamento = $preco->multipliedBy($quantidade)->toScale($escala, RoundingMode::HalfUp);

            $linhas[] = [
                'item' => $item,
                'quantidade' => $quantidade,
                'custo' => $custo,
                'preco' => $preco,
                'custoTotal' => $custoTotal,
                'faturamento' => $faturamento,
                'margemTotal' => $faturamento->minus($custoTotal)->minus($faturamento->multipliedBy($taxasVenda))
                    ->toScale($escala, RoundingMode::HalfUp),
            ];
        }

        $custoTotal = BigDecimal::sum('0.000000', ...array_column($linhas, 'custoTotal'));
        $faturamentoTotal = BigDecimal::sum('0.000000', ...array_column($linhas, 'faturamento'));
        $margemTotal = BigDecimal::sum('0.000000', ...array_column($linhas, 'margemTotal'));

        return new ResultadoCmvGeral(
            linhas: array_map(fn (array $linha) => new LinhaMix(
                produtoId: $linha['item']->produtoId,
                nome: $linha['item']->nome,
                quantidade: $linha['quantidade'],
                custoUnitario: $linha['custo'],
                precoVenda: $linha['preco'],
                custoTotal: $linha['custoTotal'],
                faturamento: $linha['faturamento'],
                margemTotal: $linha['margemTotal'],
                cmv: self::razao($linha['custoTotal'], $linha['faturamento']),
                participacaoFaturamento: self::razao($linha['faturamento'], $faturamentoTotal),
            ), $linhas),
            custoTotal: $custoTotal,
            faturamentoTotal: $faturamentoTotal,
            margemTotal: $margemTotal,
            cmvGeral: self::razao($custoTotal, $faturamentoTotal),
        );
    }

    /**
     * CMV do cardápio: média simples dos CMV % dos produtos ativos (não ponderada pelas vendas).
     *
     * @param  iterable<string|null>  $cmvs  frações; null (produto sem preço) fica de fora
     */
    public static function mediaCardapio(iterable $cmvs): ?BigDecimal
    {
        $validos = array_values(array_filter([...$cmvs], fn (?string $cmv) => $cmv !== null));

        if ($validos === []) {
            return null;
        }

        return BigDecimal::sum(...$validos)->dividedBy(count($validos), CalculadoraFicha::ESCALA_RAZAO, RoundingMode::HalfUp);
    }

    private static function razao(BigDecimal $parte, BigDecimal $todo): ?BigDecimal
    {
        return $todo->isPositive() ? $parte->dividedBy($todo, CalculadoraFicha::ESCALA_RAZAO, RoundingMode::HalfUp) : null;
    }
}
