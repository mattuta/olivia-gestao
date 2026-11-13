<?php

namespace App\Domain\Estoque;

use Brick\Math\BigDecimal;

final readonly class PosicaoEstoque
{
    /**
     * @param  ?BigDecimal  $custoMedio  média ponderada (R$/unidade base); null sem compra
     * @param  ?string  $ultimaContagem  data do último inventário fechado considerado
     * @param  list<LinhaExtrato>  $extrato
     */
    public function __construct(
        public BigDecimal $saldo,
        public ?BigDecimal $custoMedio,
        public ?string $ultimaContagem,
        public array $extrato,
    ) {}

    public function negativo(): bool
    {
        return $this->saldo->isNegative();
    }
}
