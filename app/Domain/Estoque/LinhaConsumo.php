<?php

namespace App\Domain\Estoque;

use Brick\Math\BigDecimal;

final readonly class LinhaConsumo
{
    /**
     * @param  BigDecimal  $consumoQuantidade  inicial + compras − final (unidade base)
     * @param  BigDecimal  $consumoValor  estoque inicial R$ + compras R$ − estoque final R$
     * @param  ?BigDecimal  $participacao  fração do CMV real; null se o CMV real for ≤ 0
     * @param  ?BigDecimal  $desvioQuantidade  consumo real − esperado pelas fichas; null sem baixa teórica
     * @param  ?BigDecimal  $desvioValor  desvio × custo de referência
     */
    public function __construct(
        public DadosConsumoInsumo $dados,
        public BigDecimal $consumoQuantidade,
        public BigDecimal $consumoValor,
        public ?BigDecimal $participacao,
        public ?BigDecimal $desvioQuantidade = null,
        public ?BigDecimal $desvioValor = null,
    ) {}

    /** Sobrou mais do que havia + entrou: erro de contagem ou compra não lançada. */
    public function consumoNegativo(): bool
    {
        return $this->consumoQuantidade->isNegative();
    }
}
