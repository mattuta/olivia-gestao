<?php

namespace App\Domain\Equipe;

use DateTimeInterface;

final readonly class DadosRemuneracao
{
    /**
     * @param  string  $valor  R$ por diária, hora ou mês
     * @param  string  $encargos  fração sobre o valor (0.2000 = 20%); 0 para diarista
     * @param  ?DateTimeInterface  $vigenciaFim  null = sem fim
     */
    public function __construct(
        public FormaRemuneracao $forma,
        public string $valor,
        public string $encargos,
        public DateTimeInterface $vigenciaInicio,
        public ?DateTimeInterface $vigenciaFim = null,
    ) {}

    public function vigenteEm(DateTimeInterface $data): bool
    {
        $dia = $data->format('Y-m-d');

        return $this->vigenciaInicio->format('Y-m-d') <= $dia
            && ($this->vigenciaFim === null || $dia <= $this->vigenciaFim->format('Y-m-d'));
    }
}
