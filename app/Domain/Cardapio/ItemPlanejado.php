<?php

namespace App\Domain\Cardapio;

/**
 * Produto colocado no rascunho do cardápio. $precoPlanejado null = mantém o preço atual.
 */
final readonly class ItemPlanejado
{
    public function __construct(
        public int|string $produtoId,
        public string $nome,
        public ?string $porcao,
        public string $custoUnitario,
        public ?string $precoAtual,
        public ?string $precoPlanejado,
        public string $cmvAlvo,
        public bool $ativoHoje = true,
        public bool $custoIncompleto = false,
    ) {}
}
