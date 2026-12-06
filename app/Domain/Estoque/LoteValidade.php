<?php

namespace App\Domain\Estoque;

use Brick\Math\BigDecimal;

final readonly class LoteValidade
{
    /** @param  int  $dias  dias até a validade (negativo = vencido) */
    public function __construct(
        public int $id,
        public string $validade,
        public BigDecimal $restante,
        public int $dias,
        public SituacaoValidade $situacao,
    ) {}
}
