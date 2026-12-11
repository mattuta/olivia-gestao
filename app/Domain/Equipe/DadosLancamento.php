<?php

namespace App\Domain\Equipe;

final readonly class DadosLancamento
{
    public function __construct(
        public TipoLancamento $tipo,
        public string $descricao,
        public string $valor,
    ) {}
}
