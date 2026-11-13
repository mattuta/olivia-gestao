<?php

namespace App\Domain\Cardapio;

use Brick\Math\BigDecimal;

final readonly class SugestaoProducao
{
    /**
     * @param  ?BigDecimal  $media  média vendida nos dias de referência; null sem histórico
     * @param  int  $dias  quantos dias de referência tinham dado
     * @param  ?int  $quantidade  sugestão arredondada para cima; null sem histórico
     */
    public function __construct(
        public ?BigDecimal $media,
        public int $dias,
        public BigDecimal $reaproveitavel,
        public ?int $quantidade,
    ) {}
}
