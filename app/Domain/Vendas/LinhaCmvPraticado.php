<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

/**
 * Totais de um produto/combo (ou do período): preço de tabela × o que foi cobrado, e o custo.
 */
final readonly class LinhaCmvPraticado
{
    public function __construct(
        public string $nome,
        public BigDecimal $quantidade,
        /** preço de tabela × quantidade (o que seria cobrado sem desconto) */
        public BigDecimal $bruto,
        /** descontos dados (sem as cortesias) */
        public BigDecimal $descontos,
        /** valor de tabela dos itens dados de cortesia */
        public BigDecimal $cortesias,
        /** o que foi cobrado */
        public BigDecimal $faturamento,
        public BigDecimal $custo,
        /** custo ÷ bruto (null sem bruto) */
        public ?BigDecimal $cmvTabela,
        /** custo ÷ faturamento (null sem faturamento) */
        public ?BigDecimal $cmvPraticado,
    ) {}

    /** Quanto o CMV subiu por causa dos descontos e cortesias (fração; null se não dá para comparar). */
    public function diferenca(): ?BigDecimal
    {
        return $this->cmvTabela !== null && $this->cmvPraticado !== null ? $this->cmvPraticado->minus($this->cmvTabela) : null;
    }
}
