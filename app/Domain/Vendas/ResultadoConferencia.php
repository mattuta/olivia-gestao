<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

final readonly class ResultadoConferencia
{
    public function __construct(
        public BigDecimal $fundoTroco,
        public BigDecimal $recebidoDinheiro,
        public BigDecimal $suprimentos,
        public BigDecimal $sangrias,
        public BigDecimal $esperado,
        /** null enquanto o dinheiro não foi contado. */
        public ?BigDecimal $contado,
        /** contado − esperado: > 0 sobra, < 0 falta; null sem contagem. */
        public ?BigDecimal $diferenca,
    ) {}
}
