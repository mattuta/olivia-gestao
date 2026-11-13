<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

/**
 * Realizado × meta do mês (seção 3 de docs/06-indices-e-projecoes.md).
 */
final readonly class ResultadoAcompanhamento
{
    /**
     * @param  list<LinhaDia>  $linhas  dias abertos + dias extras com fechamento, em ordem
     * @param  int  $diasConsiderados  dias que já contam no acumulado
     * @param  list<string>  $diasSemFechamento  'Y-m-d' de dias abertos já passados sem lançamento (contam como zero)
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $realizado,
        public BigDecimal $metaMes,
        public BigDecimal $metaAteHoje,
        public ?BigDecimal $atingimentoAcumulado,
        public int $diasConsiderados,
        public array $diasSemFechamento,
        public ?BigDecimal $projecao,
        public ?BigDecimal $ticketMedio,
        public ?BigDecimal $faturamentoPorHora,
    ) {}
}
