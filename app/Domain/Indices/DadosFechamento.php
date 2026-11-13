<?php

namespace App\Domain\Indices;

use DateTimeInterface;

final readonly class DadosFechamento
{
    /**
     * @param  ?int  $numVendas  atendimentos do dia (null = não informado)
     * @param  ?string  $horasAbertas  null = não informado
     */
    public function __construct(
        public DateTimeInterface $data,
        public string $faturamento,
        public ?int $numVendas = null,
        public ?string $horasAbertas = null,
    ) {}
}
