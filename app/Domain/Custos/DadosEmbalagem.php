<?php

namespace App\Domain\Custos;

/**
 * Embalagem de um insumo: contém unidade base diretamente (Pacote = 500 g)
 * ou N unidades de outra embalagem do mesmo insumo (Caixa = 400 Sachês).
 */
final readonly class DadosEmbalagem
{
    public function __construct(
        public int|string $id,
        public string $nome,
        public ?string $quantidadeContida,
        public ?Unidade $unidadeContida = null,
        public int|string|null $filhaId = null,
    ) {}
}
