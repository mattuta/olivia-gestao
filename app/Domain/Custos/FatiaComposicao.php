<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

/**
 * Parte de uma ficha no resumo de composição: um componente ou um custo adicional.
 */
final readonly class FatiaComposicao
{
    /**
     * @param  ?DadosComponente  $componente  null para custo adicional
     * @param  ?BigDecimal  $qtdBase  quantidade na unidade base (null para custo adicional)
     * @param  BigDecimal  $custo  custo da fatia por unidade da ficha (lote da preparação, unidade do produto)
     * @param  ?BigDecimal  $fracaoCusto  custo ÷ custo total; null com custo total zero
     * @param  ?BigDecimal  $fracaoQuantidade  qtd ÷ qtd total; null sem unidade comum
     */
    public function __construct(
        public string $nome,
        public ?DadosComponente $componente,
        public ?BigDecimal $qtdBase,
        public BigDecimal $custo,
        public bool $incompleto,
        public ?BigDecimal $fracaoCusto,
        public ?BigDecimal $fracaoQuantidade,
    ) {}
}
