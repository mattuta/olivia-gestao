<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class LinhaFicha
{
    /** @param  bool  $projetado  usa custo projetado (no insumo da linha ou dentro da sub-receita) */
    public function __construct(
        public DadosComponente $componente,
        public string $nomeItem,
        public BigDecimal $qtdBase,
        public BigDecimal $qtdBruta,
        public BigDecimal $custoLinha,
        public bool $incompleto,
        public bool $projetado = false,
    ) {}
}
