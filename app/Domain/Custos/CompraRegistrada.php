<?php

namespace App\Domain\Custos;

/**
 * Item de compra já gravado de um insumo, usado para definir o custo vigente.
 */
final readonly class CompraRegistrada
{
    public function __construct(
        public int|string $compraId,
        public string $data,
        public string $precoTotal,
        public string $quantidadeTotalBase,
    ) {}
}
