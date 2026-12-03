<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

final readonly class ResultadoVenda
{
    /**
     * @param  list<LinhaVenda>  $linhas
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $bruto,
        public BigDecimal $subtotal,
        public BigDecimal $descontoVenda,
        public BigDecimal $total,
    ) {}

    /** Desconto dos itens + desconto da venda (cortesia incluída). */
    public function descontoTotal(): BigDecimal
    {
        return $this->bruto->minus($this->total);
    }
}
