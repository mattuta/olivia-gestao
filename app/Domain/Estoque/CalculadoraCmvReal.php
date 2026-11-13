<?php

namespace App\Domain\Estoque;

use App\Domain\Custos\CalculadoraCustoInsumo;
use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

/**
 * CMV real pelo inventário (seção 7.3 de docs/02-dominio-e-calculos.md):
 * estoque inicial R$ + compras do período R$ − estoque final R$, dividido pelo faturamento real.
 * Com a baixa teórica das vendas, compara o consumo real de cada insumo com o esperado pelas fichas.
 */
final class CalculadoraCmvReal
{
    /**
     * @param  iterable<DadosConsumoInsumo>  $insumos
     * @param  ?BigNumber|int|string  $cmvTeorico  fração do CMV teórico do mesmo período (mix vendido), para comparar
     */
    public static function calcular(
        iterable $insumos,
        BigNumber|int|string $faturamento,
        BigNumber|int|string|null $cmvTeorico = null,
    ): ResultadoCmvReal {
        $escala = CalculadoraCustoInsumo::ESCALA_CUSTO;
        $inicial = $compras = $final = BigDecimal::zero();
        $consumos = [];

        foreach ($insumos as $dados) {
            $inicial = $inicial->plus($dados->inicialValor);
            $compras = $compras->plus($dados->comprasValor);
            $final = $final->plus($dados->finalValor);

            $consumos[] = [
                $dados,
                BigDecimal::of($dados->inicialQuantidade)->plus($dados->comprasQuantidade)->minus($dados->finalQuantidade),
                BigDecimal::of($dados->inicialValor)->plus($dados->comprasValor)->minus($dados->finalValor),
            ];
        }

        $cmv = $inicial->plus($compras)->minus($final);
        $faturamento = BigDecimal::of($faturamento);
        $percentual = $faturamento->isPositive() ? $cmv->dividedBy($faturamento, $escala, RoundingMode::HalfUp) : null;
        $cmvTeorico = $cmvTeorico === null ? null : BigDecimal::of($cmvTeorico);

        $esperado = $desvio = null;

        $linhas = array_map(function (array $consumo) use ($cmv, $escala, &$esperado, &$desvio) {
            /** @var DadosConsumoInsumo $dados */
            [$dados, $quantidade, $valor] = $consumo;
            $desvioQuantidade = $desvioValor = null;

            // Desvio só para quem foi contado nos dois inventários; os demais aparecem nos avisos de "não contado"
            if ($dados->esperadoQuantidade !== null && $dados->contadoNoInicial && $dados->contadoNoFinal) {
                $custo = BigDecimal::of($dados->custoReferencia ?? '0');
                $desvioQuantidade = $quantidade->minus($dados->esperadoQuantidade);
                $desvioValor = $desvioQuantidade->multipliedBy($custo)->toScale($escala, RoundingMode::HalfUp);
                $esperado = ($esperado ?? BigDecimal::zero())->plus(BigDecimal::of($dados->esperadoQuantidade)->multipliedBy($custo)->toScale($escala, RoundingMode::HalfUp));
                $desvio = ($desvio ?? BigDecimal::zero())->plus($desvioValor);
            }

            return new LinhaConsumo(
                dados: $dados,
                consumoQuantidade: $quantidade,
                consumoValor: $valor,
                participacao: $cmv->isPositive() ? $valor->dividedBy($cmv, $escala, RoundingMode::HalfUp) : null,
                desvioQuantidade: $desvioQuantidade,
                desvioValor: $desvioValor,
            );
        }, $consumos);

        usort($linhas, fn (LinhaConsumo $a, LinhaConsumo $b) => $b->consumoValor->compareTo($a->consumoValor));

        return new ResultadoCmvReal(
            estoqueInicial: $inicial,
            compras: $compras,
            estoqueFinal: $final,
            cmvValor: $cmv,
            faturamento: $faturamento,
            cmvPercentual: $percentual,
            cmvTeorico: $cmvTeorico,
            diferenca: $percentual !== null && $cmvTeorico !== null ? $percentual->minus($cmvTeorico) : null,
            linhas: $linhas,
            esperadoValor: $esperado,
            desvioValor: $desvio,
        );
    }
}
