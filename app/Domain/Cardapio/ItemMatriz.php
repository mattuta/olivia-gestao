<?php

namespace App\Domain\Cardapio;

use Brick\Math\BigDecimal;

final readonly class ItemMatriz
{
    public function __construct(
        public int $produtoId,
        public string $nome,
        public BigDecimal $quantidade,
        public BigDecimal $participacaoQuantidade,
        public BigDecimal $margemUnitaria,
        public BigDecimal $margemTotal,
        public bool $popular,
        public bool $lucrativo,
        public ClassificacaoCardapio $classificacao,
    ) {}
}
