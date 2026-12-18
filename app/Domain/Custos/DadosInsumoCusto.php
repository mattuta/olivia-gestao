<?php

namespace App\Domain\Custos;

/**
 * Insumo como a ficha o enxerga: unidade base e custo vigente (null = sem compra, custo incompleto;
 * $projetado = ainda sem compra, com custo projetado).
 */
final readonly class DadosInsumoCusto
{
    public function __construct(
        public int|string $id,
        public string $nome,
        public Unidade $unidadeBase,
        public ?string $custoUnitarioBase,
        public bool $projetado = false,
    ) {}
}
