<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

final readonly class ResultadoMaquininha
{
    /**
     * @param  array<string, BigDecimal>  $custoPorModalidade  modalidade → R$ de taxa no mês
     * @param  ?BigDecimal  $taxaEfetiva  custo do mês ÷ volume (null sem volume)
     * @param  ?BigDecimal  $diferencaAtual  custo do mês − o da atual (negativo = economiza; null sem atual)
     * @param  ?BigDecimal  $virada  volume mensal em que empata com a mais barata (null = nunca empata ou é ela)
     * @param  bool  $compensaAcima  true: fica mais barata que a primeira acima da virada; false: abaixo
     */
    public function __construct(
        public DadosMaquininha $maquininha,
        public array $custoPorModalidade,
        public BigDecimal $custoTaxas,
        public BigDecimal $custoFixo,
        public BigDecimal $custoMes,
        public ?BigDecimal $taxaEfetiva,
        public ?BigDecimal $diferencaAtual,
        public ?BigDecimal $virada,
        public bool $compensaAcima,
    ) {}
}
