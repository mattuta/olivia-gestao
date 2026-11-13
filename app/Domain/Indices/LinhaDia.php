<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use DateTimeImmutable;

final readonly class LinhaDia
{
    /**
     * @param  bool  $aberto  dia previsto no calendário (dia extra com fechamento = false)
     * @param  bool  $passado  entra no acumulado (dia aberto já passado ou com fechamento)
     */
    public function __construct(
        public DateTimeImmutable $data,
        public bool $aberto,
        public bool $passado,
        public ?BigDecimal $meta,
        public ?BigDecimal $realizado,
        public ?BigDecimal $atingimento,
        public BigDecimal $metaAcumulada,
        public BigDecimal $realizadoAcumulado,
    ) {}
}
