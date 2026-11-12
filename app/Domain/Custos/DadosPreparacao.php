<?php

namespace App\Domain\Custos;

/**
 * Preparação (sub-receita) feita em lote, com rendimento.
 */
final readonly class DadosPreparacao
{
    /**
     * @param  list<DadosComponente>  $componentes
     */
    public function __construct(
        public int|string $id,
        public string $nome,
        public string $rendimentoQtd,
        public Unidade $rendimentoUnidade,
        public array $componentes,
    ) {}
}
