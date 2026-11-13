<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * "E se o café subir 10%?" — aplica a variação no custo de um insumo, sem gravar nada.
 * O resultado alimenta a CalculadoraFicha no lugar dos custos reais.
 */
final class SimuladorVariacao
{
    /**
     * @param  array<int|string, DadosInsumoCusto>  $insumos
     * @param  string  $variacao  fração: 0.10 = +10%, -0.05 = −5%
     * @return array<int|string, DadosInsumoCusto> cópia com o insumo alterado
     */
    public static function aplicar(array $insumos, int|string $insumoId, string $variacao): array
    {
        $fator = BigDecimal::one()->plus($variacao);

        if ($fator->isNegative()) {
            throw new InvalidArgumentException('A variação não pode deixar o custo negativo (mínimo −100%).');
        }

        $insumo = $insumos[$insumoId] ?? throw new InvalidArgumentException("Insumo {$insumoId} não informado.");

        if ($insumo->custoUnitarioBase === null) {
            return $insumos;
        }

        $insumos[$insumoId] = new DadosInsumoCusto(
            $insumo->id,
            $insumo->nome,
            $insumo->unidadeBase,
            (string) BigDecimal::of($insumo->custoUnitarioBase)
                ->multipliedBy($fator)
                ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
        );

        return $insumos;
    }

    /**
     * Troca o custo de um insumo por outro (ex.: o custo de antes de uma compra), sem gravar.
     *
     * @param  array<int|string, DadosInsumoCusto>  $insumos
     * @return array<int|string, DadosInsumoCusto>
     */
    public static function substituir(array $insumos, int|string $insumoId, ?string $custo): array
    {
        $insumo = $insumos[$insumoId] ?? throw new InvalidArgumentException("Insumo {$insumoId} não informado.");

        $insumos[$insumoId] = new DadosInsumoCusto($insumo->id, $insumo->nome, $insumo->unidadeBase, $custo);

        return $insumos;
    }
}
