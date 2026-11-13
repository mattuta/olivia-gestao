<?php

namespace App\Domain\Indices;

final readonly class DadosMeioPagamento
{
    /**
     * @param  string  $taxa  fração (0.015 = 1,5%)
     * @param  string  $participacao  fração do faturamento (Σ de todos = 1)
     */
    public function __construct(
        public string $nome,
        public string $taxa,
        public string $participacao,
    ) {}
}
