<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Formatação pt_BR para exibição. Arredonda (HALF_UP) apenas aqui, nunca nos cálculos.
 * Não aceita float de propósito: valores chegam como string (decimal do banco) ou BigDecimal.
 */
final class Formato
{
    public static function moeda(BigNumber|int|string $valor, int $casas = 2): string
    {
        $numero = self::numero($valor, $casas);

        return str_starts_with($numero, '-')
            ? '-R$ '.substr($numero, 1)
            : 'R$ '.$numero;
    }

    /** Recebe fração (0.25) e exibe percentual (25,0%). */
    public static function percentual(BigNumber|int|string $fracao, int $casas = 1): string
    {
        return self::numero(BigDecimal::of($fracao)->multipliedBy(100), $casas).'%';
    }

    /** Quantidade sem zeros à direita: 400.000 → "400"; 1500 → "1.500"; 1.5 → "1,5". */
    public static function quantidade(BigNumber|int|string $valor): string
    {
        $valor = BigDecimal::of($valor)->strippedOfTrailingZeros();

        return self::numero($valor, max(0, $valor->getScale()));
    }

    /** "Novembro/2026" */
    public static function mes(DateTimeInterface $data): string
    {
        return ucfirst(CarbonImmutable::instance($data)->locale('pt_BR')->translatedFormat('F/Y'));
    }

    public static function numero(BigNumber|int|string $valor, int $casas = 2): string
    {
        $arredondado = BigDecimal::of($valor)->toScale($casas, RoundingMode::HalfUp);

        $negativo = $arredondado->isNegative();
        [$inteiro, $decimal] = array_pad(explode('.', (string) $arredondado->abs()), 2, '');

        $inteiro = strrev(implode('.', str_split(strrev($inteiro), 3)));

        return ($negativo ? '-' : '').$inteiro.($casas > 0 ? ','.$decimal : '');
    }
}
