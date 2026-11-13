<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

final readonly class LinhaDiaSemana
{
    /**
     * @param  int  $diaSemana  0 = domingo … 6 = sábado
     * @param  ?BigDecimal  $atingimento  Σ faturamento ÷ Σ meta dos dias com meta
     * @param  BigDecimal  $margemContribuicao  faturamento médio × MC
     * @param  ?BigDecimal  $resultado  margem de contribuição média − custo fixo por dia aberto
     */
    public function __construct(
        public int $diaSemana,
        public int $dias,
        public BigDecimal $faturamentoMedio,
        public ?BigDecimal $atendimentosMedio,
        public ?BigDecimal $ticketMedio,
        public ?BigDecimal $atingimento,
        public BigDecimal $margemContribuicao,
        public ?BigDecimal $resultado,
    ) {}
}
