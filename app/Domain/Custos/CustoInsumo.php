<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

/**
 * Custo vigente do insumo. Sem compra: R$ 0 com $incompleto = true (aviso "custo incompleto").
 */
final readonly class CustoInsumo
{
    public function __construct(
        public BigDecimal $custoUnitarioBase,
        public bool $incompleto,
    ) {}

    public static function incompleto(): self
    {
        return new self(BigDecimal::zero(), true);
    }
}
