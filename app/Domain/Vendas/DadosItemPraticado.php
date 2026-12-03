<?php

namespace App\Domain\Vendas;

/**
 * Item de venda paga do PDV, com as cópias gravadas na venda (preço, valor cobrado e custo).
 * `chave` agrupa o mesmo produto ou combo ("produto:3", "combo:1").
 */
final readonly class DadosItemPraticado
{
    public function __construct(
        public string $chave,
        public string $nome,
        public string $quantidade,
        public string $precoUnitario,
        public string $valor,
        /** null = custo incompleto na hora da venda */
        public ?string $custoUnitario,
    ) {}
}
