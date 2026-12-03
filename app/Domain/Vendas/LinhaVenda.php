<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

/**
 * Item da venda calculado: bruto, líquido do desconto do item, parte do desconto da venda e valor final.
 */
final readonly class LinhaVenda
{
    public function __construct(
        public DadosItemVenda $item,
        public BigDecimal $bruto,
        public BigDecimal $liquido,
        public BigDecimal $descontoRateado,
        public BigDecimal $valor,
    ) {}
}
