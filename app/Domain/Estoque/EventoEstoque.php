<?php

namespace App\Domain\Estoque;

/**
 * Algo que mexe no estoque de um insumo, sempre na unidade base.
 * $valor só existe na compra (preço total do item).
 */
final readonly class EventoEstoque
{
    public function __construct(
        public string $data,
        public TipoEvento $tipo,
        public string $quantidade,
        public ?string $valor = null,
        public int $ordem = 0,
        public ?string $descricao = null,
    ) {}
}
