<?php

namespace App\Domain\Indices;

final readonly class ParametrosIndices
{
    /**
     * Percentuais como fração.
     *
     * @param  ?string  $ticketMedio  null = não informado (sem clientes/dia)
     */
    public function __construct(
        public string $custosFixos,
        public string $cmv,
        public string $taxaMedia,
        public string $perdas,
        public string $lucroDesejado,
        public int $diasAbertos,
        public ?string $ticketMedio = null,
        public string $outrosVariaveis = '0',
    ) {}

    public function com(mixed ...$alteracoes): self
    {
        return new self(...[...get_object_vars($this), ...$alteracoes]);
    }
}
