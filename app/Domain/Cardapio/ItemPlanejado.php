<?php

namespace App\Domain\Cardapio;

/**
 * Item do rascunho do cardápio: um produto (ficha) ou uma ideia (sem ficha, com custo estimado).
 * $precoPlanejado null = mantém o preço atual. $custoUnitario null = custo a definir (só ideia).
 * $quantidadeDia = mix estimado (unidades vendidas por dia); null = fora do mix.
 */
final readonly class ItemPlanejado
{
    public function __construct(
        public int|string $produtoId,
        public string $nome,
        public ?string $porcao,
        public ?string $custoUnitario,
        public ?string $precoAtual,
        public ?string $precoPlanejado,
        public string $cmvAlvo,
        public bool $ativoHoje = true,
        public bool $custoIncompleto = false,
        public ?string $quantidadeDia = null,
        public bool $ideia = false,
    ) {}
}
