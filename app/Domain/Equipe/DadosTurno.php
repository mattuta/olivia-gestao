<?php

namespace App\Domain\Equipe;

use DateTimeInterface;

final readonly class DadosTurno
{
    /**
     * @param  ?Presenca  $presenca  null = a conferir
     * @param  string  $horas  horas trabalhadas (as reais, se conferidas; senão as da escala)
     */
    public function __construct(
        public DateTimeInterface $data,
        public ?Presenca $presenca,
        public string $horas,
    ) {}
}
