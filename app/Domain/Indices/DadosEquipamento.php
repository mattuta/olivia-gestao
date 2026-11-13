<?php

namespace App\Domain\Indices;

use DateTimeInterface;

final readonly class DadosEquipamento
{
    public function __construct(
        public string $nome,
        public string $valorCompra,
        public DateTimeInterface $dataAquisicao,
        public int $vidaUtilMeses,
        public bool $entraNoPe = true,
    ) {}
}
