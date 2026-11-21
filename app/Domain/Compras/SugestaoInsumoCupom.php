<?php

namespace App\Domain\Compras;

use App\Domain\Custos\Unidade;

/** Insumo novo sugerido a partir de um item do cupom: unidade base e a embalagem em que ele veio. */
final readonly class SugestaoInsumoCupom
{
    public function __construct(
        public Unidade $unidadeBase,
        public string $embalagem,
        public string $quantidade,
        public Unidade $unidade,
    ) {}
}
