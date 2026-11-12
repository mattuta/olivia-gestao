<?php

namespace App\Domain\Custos;

final readonly class SugestaoEmbalagem
{
    public function __construct(
        public string $nome,
        public string $quantidade,
        public Unidade $unidade,
    ) {}

    public function descricao(): string
    {
        return "{$this->nome} = {$this->quantidade} {$this->unidade->value}";
    }
}
