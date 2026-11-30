<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

/**
 * Item do combo calculado: custo e preço avulso da quantidade do item.
 */
final readonly class LinhaCombo
{
    public function __construct(
        public DadosItemCombo $item,
        public BigDecimal $custo,
        public BigDecimal $precoAvulso,
    ) {}
}
