<?php

namespace App\Domain\Equipe;

use Brick\Math\BigDecimal;

final readonly class ResultadoPagamento
{
    /**
     * @param  list<LinhaPagamento>  $linhas
     * @param  list<string>  $avisos
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $base,
        public BigDecimal $extras,
        public BigDecimal $descontos,
        public BigDecimal $total,
        public int $diasTrabalhados,
        public BigDecimal $horasTrabalhadas,
        public int $faltas,
        public int $aConferir,
        public array $avisos,
    ) {}
}
