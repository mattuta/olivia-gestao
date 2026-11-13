<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

final readonly class ResultadoPerda
{
    /**
     * @param  ?BigDecimal  $percentual  custo descartado ÷ faturamento; null sem faturamento
     */
    public function __construct(
        public BigDecimal $custoDescartado,
        public BigDecimal $custoConsumo,
        public ?BigDecimal $percentual,
    ) {}
}
