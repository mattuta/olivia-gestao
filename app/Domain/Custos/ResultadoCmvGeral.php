<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class ResultadoCmvGeral
{
    /**
     * @param  list<LinhaMix>  $linhas
     * @param  ?BigDecimal  $cmvGeral  custo_total ÷ faturamento_total; null sem faturamento
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $custoTotal,
        public BigDecimal $faturamentoTotal,
        public BigDecimal $margemTotal,
        public ?BigDecimal $cmvGeral,
    ) {}
}
