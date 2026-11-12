<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class ResultadoItemCompra
{
    public function __construct(
        public BigDecimal $conteudoBaseSnapshot,
        public BigDecimal $quantidadeTotalBase,
        public BigDecimal $precoTotal,
        public BigDecimal $custoUnitarioBase,
    ) {}
}
