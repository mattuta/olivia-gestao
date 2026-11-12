<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;

final class ConversorUnidade
{
    /**
     * Converte a quantidade para a unidade base (kg→g, l→ml).
     * Com $base informada, bloqueia conversão entre grupos (g ↔ ml) sem densidade.
     */
    public static function paraBase(BigNumber|int|string $quantidade, Unidade $unidade, ?Unidade $base = null): BigDecimal
    {
        if ($base !== null && $unidade->base() !== $base->base()) {
            throw CalculoInvalido::unidadeIncompativel($unidade, $base);
        }

        return BigDecimal::of($quantidade)->multipliedBy($unidade->fator());
    }
}
