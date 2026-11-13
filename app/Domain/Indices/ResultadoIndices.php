<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

/**
 * Índices do mês. Os valores que dependem de MC > 0 ou de dias abertos ficam null quando impossíveis.
 */
final readonly class ResultadoIndices
{
    public function __construct(
        public BigDecimal $custosFixos,
        public BigDecimal $variaveis,
        public BigDecimal $mc,
        public bool $possivel,
        public ?BigDecimal $pontoEquilibrio,
        public ?BigDecimal $metaMes,
        public ?BigDecimal $metaDia,
        public ?BigDecimal $pontoEquilibrioDia,
        public ?int $clientesDia,
        public ?BigDecimal $custoFixoPorDia,
    ) {}
}
