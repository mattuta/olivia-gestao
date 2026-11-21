<?php

namespace App\Domain\Compras;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Contas da importação de cupom: rateio do desconto/acréscimo da nota pelos itens
 * e conversão entre a quantidade do cupom e a quantidade de embalagens cadastradas.
 */
final class CalculadoraCupom
{
    /**
     * Distribui o valor a pagar pelos itens, na proporção do valor de cada um (2 casas, HALF_UP).
     * A diferença de centavos do arredondamento vai para o item de maior valor, para a soma bater com a nota.
     *
     * @param  list<string>  $valoresItens
     * @return list<string>
     */
    public static function ratear(array $valoresItens, string $valorAPagar): array
    {
        $soma = BigDecimal::zero();

        foreach ($valoresItens as $valor) {
            $soma = $soma->plus($valor);
        }

        if ($soma->isZero()) {
            return array_map(fn ($valor) => (string) BigDecimal::of($valor)->toScale(2), $valoresItens);
        }

        $pagar = BigDecimal::of($valorAPagar);
        $rateados = [];
        $somaRateada = BigDecimal::zero();
        $maior = 0;

        foreach ($valoresItens as $indice => $valor) {
            $rateado = BigDecimal::of($valor)->multipliedBy($pagar)->dividedBy($soma, 2, RoundingMode::HalfUp);
            $rateados[$indice] = $rateado;
            $somaRateada = $somaRateada->plus($rateado);

            if ($rateado->isGreaterThan($rateados[$maior])) {
                $maior = $indice;
            }
        }

        $rateados[$maior] = $rateados[$maior]->plus($pagar->toScale(2)->minus($somaRateada));

        return array_map(fn (BigDecimal $valor) => (string) $valor, $rateados);
    }

    /** Quantas embalagens cadastradas há em 1 unidade do cupom (6 casas, HALF_UP). */
    public static function fator(string $qtdEmbalagens, string $qtdCupom): string
    {
        return (string) BigDecimal::of($qtdEmbalagens)->dividedBy($qtdCupom, 6, RoundingMode::HalfUp);
    }

    /** Quantidade de embalagens para a quantidade do cupom (3 casas, HALF_UP). */
    public static function qtdEmbalagens(string $qtdCupom, string $fator): string
    {
        return (string) BigDecimal::of($qtdCupom)->multipliedBy($fator)->toScale(3, RoundingMode::HalfUp);
    }
}
