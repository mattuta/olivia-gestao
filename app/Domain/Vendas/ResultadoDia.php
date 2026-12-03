<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

/**
 * O que o PDV leva para o fechamento do dia.
 */
final readonly class ResultadoDia
{
    /**
     * @param  array<int, BigDecimal>  $pagamentos  meio_pagamento_id => valor
     * @param  array<int, BigDecimal>  $vendas  produto_id => quantidade (combos explodidos)
     */
    public function __construct(
        public array $pagamentos,
        public BigDecimal $faturamento,
        public int $numVendas,
        public array $vendas,
    ) {}
}
