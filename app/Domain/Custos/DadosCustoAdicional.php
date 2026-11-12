<?php

namespace App\Domain\Custos;

/**
 * Custo fixo por unidade vendida (ex.: "água + energia" R$ 0,05).
 */
final readonly class DadosCustoAdicional
{
    public function __construct(
        public string $descricao,
        public string $valor,
        public bool $entraNoCmv = true,
    ) {}
}
