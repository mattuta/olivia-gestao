<?php

namespace App\Domain\Custos;

final readonly class LinhaVendaCsv
{
    public function __construct(
        public int $numeroLinha,
        public string $produto,
        public string $quantidade,
    ) {}
}
