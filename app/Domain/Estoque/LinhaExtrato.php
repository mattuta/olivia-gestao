<?php

namespace App\Domain\Estoque;

use Brick\Math\BigDecimal;

/**
 * Evento já processado, com o saldo e o custo médio logo depois dele.
 * Na contagem, $movimento é o ajuste (contado − saldo anterior).
 */
final readonly class LinhaExtrato
{
    public function __construct(
        public EventoEstoque $evento,
        public BigDecimal $movimento,
        public BigDecimal $saldo,
        public ?BigDecimal $custoMedio,
    ) {}
}
