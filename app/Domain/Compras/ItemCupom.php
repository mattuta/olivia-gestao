<?php

namespace App\Domain\Compras;

final readonly class ItemCupom
{
    /**
     * @param  string  $codigo  código do produto no emitente (vazio se a página não mostra)
     * @param  string  $quantidade  decimal com ponto
     * @param  string  $valorTotal  valor do item antes de desconto/acréscimo da nota, 2 casas
     */
    public function __construct(
        public string $descricao,
        public string $codigo,
        public string $quantidade,
        public string $unidade,
        public string $valorUnitario,
        public string $valorTotal,
    ) {}
}
