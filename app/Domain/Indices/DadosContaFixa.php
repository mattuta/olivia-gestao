<?php

namespace App\Domain\Indices;

use DateTimeInterface;

final readonly class DadosContaFixa
{
    /**
     * @param  string  $valor  R$ por ocorrência (mensal: por mês; anual: por ano)
     * @param  ?DateTimeInterface  $vigenciaFim  null = sem fim
     */
    public function __construct(
        public string $nome,
        public ?string $categoria,
        public string $valor,
        public Recorrencia $recorrencia,
        public DateTimeInterface $vigenciaInicio,
        public ?DateTimeInterface $vigenciaFim = null,
    ) {}
}
