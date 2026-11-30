<?php

namespace App\Domain\Custos;

/**
 * Produto dentro de um combo, com o custo e o preço vigentes da ficha.
 */
final readonly class DadosItemCombo
{
    public function __construct(
        public string $nome,
        public string $quantidade,
        public string $custoUnitario,
        public string $precoVenda,
        public bool $incompleto = false,
    ) {}
}
