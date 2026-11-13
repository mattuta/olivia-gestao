<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

/**
 * Uma compra no histórico de custo de um insumo (itens da mesma compra já somados).
 * $variacao é fração sobre a compra anterior (0.10 = +10%); null na primeira compra.
 */
final readonly class PontoHistorico
{
    public function __construct(
        public int|string $compraId,
        public string $data,
        public BigDecimal $quantidadeBase,
        public BigDecimal $precoTotal,
        public BigDecimal $custoUnitario,
        public ?BigDecimal $custoAnterior,
        public ?BigDecimal $variacao,
    ) {}

    /** Subiu mais que o limite (fração)? Limite 0 ou vazio desliga o alerta. */
    public function altaAcimaDe(BigDecimal|string|null $limite): bool
    {
        if ($limite === null || $limite === '' || ! BigDecimal::of($limite)->isPositive()) {
            return false;
        }

        return $this->variacao !== null && $this->variacao->isGreaterThan($limite);
    }
}
