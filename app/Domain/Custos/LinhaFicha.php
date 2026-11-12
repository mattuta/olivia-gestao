<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class LinhaFicha
{
    public function __construct(
        public DadosComponente $componente,
        public string $nomeItem,
        public BigDecimal $qtdBase,
        public BigDecimal $qtdBruta,
        public BigDecimal $custoLinha,
        public bool $incompleto,
    ) {}
}
