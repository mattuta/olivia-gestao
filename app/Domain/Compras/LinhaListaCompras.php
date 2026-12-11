<?php

namespace App\Domain\Compras;

use Brick\Math\BigDecimal;

final readonly class LinhaListaCompras
{
    /**
     * Quantidades na unidade base do insumo.
     *
     * @param  ?BigDecimal  $saldo  null = estoque não descontado
     * @param  ?int  $embalagens  null = sem embalagem com conteúdo (compra na unidade base)
     * @param  ?BigDecimal  $comprado  embalagens × conteúdo (null sem embalagem)
     * @param  ?BigDecimal  $sobra  comprado − a comprar
     * @param  ?BigDecimal  $custo  null = insumo sem custo (custo incompleto)
     */
    public function __construct(
        public int|string $insumoId,
        public BigDecimal $necessario,
        public ?BigDecimal $saldo,
        public BigDecimal $aComprar,
        public ?int $embalagens,
        public ?BigDecimal $comprado,
        public ?BigDecimal $sobra,
        public ?BigDecimal $custo,
    ) {}
}
