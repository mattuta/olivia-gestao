<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class LinhaMix
{
    public function __construct(
        public int|string $produtoId,
        public string $nome,
        public BigDecimal $quantidade,
        public BigDecimal $custoUnitario,
        public BigDecimal $precoVenda,
        public BigDecimal $custoTotal,
        public BigDecimal $faturamento,
        /** Faturamento − custo − taxas de venda */
        public BigDecimal $margemTotal,
        public ?BigDecimal $cmv,
        public ?BigDecimal $participacaoFaturamento,
    ) {}
}
