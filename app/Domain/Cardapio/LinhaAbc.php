<?php

namespace App\Domain\Cardapio;

use Brick\Math\BigDecimal;

final readonly class LinhaAbc
{
    /**
     * @param  BigDecimal  $participacao  margem do item ÷ margem total positiva
     * @param  BigDecimal  $acumulada  participação acumulada até este item (ordem decrescente de margem)
     * @param  string  $classe  'A' | 'B' | 'C'
     */
    public function __construct(
        public int $produtoId,
        public string $nome,
        public BigDecimal $quantidade,
        public BigDecimal $margemTotal,
        public BigDecimal $participacao,
        public BigDecimal $acumulada,
        public string $classe,
    ) {}
}
