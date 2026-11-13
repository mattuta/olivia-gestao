<?php

namespace App\Domain\Custos;

/**
 * Produto vendido num período: custo e preço vigentes × quantidade vendida.
 */
final readonly class ItemMix
{
    public function __construct(
        public int|string $produtoId,
        public string $nome,
        public string $custoUnitario,
        public string $precoVenda,
        public string $quantidade,
    ) {}
}
