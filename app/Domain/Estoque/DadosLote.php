<?php

namespace App\Domain\Estoque;

/**
 * Um item de compra visto como lote: quanto entrou (unidade base), quando e até quando vale.
 * `ordem` desempata compras do mesmo dia (id do item).
 */
final readonly class DadosLote
{
    public function __construct(
        public int $id,
        public string $data,
        public string $quantidade,
        public ?string $validade,
        public bool $encerrado = false,
        public int $ordem = 0,
    ) {}
}
