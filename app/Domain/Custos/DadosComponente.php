<?php

namespace App\Domain\Custos;

/**
 * Linha de uma ficha: quantidade de um insumo ou de uma preparação, com fator de correção (perdas de preparo).
 */
final readonly class DadosComponente
{
    public function __construct(
        public TipoItem $tipo,
        public int|string $itemId,
        public string $quantidade,
        public Unidade $unidade,
        public string $fatorCorrecao = '1',
    ) {}
}
