<?php

namespace App\Domain\Vendas;

/**
 * Item da venda: um produto ou um combo, com o preço copiado na hora da venda.
 * No combo, `composicao` é a composição gravada (produto_id => quantidade de cada produto por combo).
 */
final readonly class DadosItemVenda
{
    /**
     * @param  array<int, string>  $composicao
     */
    public function __construct(
        public string $nome,
        public string $quantidade,
        public string $precoUnitario,
        public string $desconto = '0',
        public ?int $produtoId = null,
        public array $composicao = [],
    ) {}

    public function ehCombo(): bool
    {
        return $this->produtoId === null;
    }
}
