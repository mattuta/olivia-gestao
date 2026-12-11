<?php

namespace App\Domain\Equipe;

/** Ponto de um turno da escala; sem presença = ainda a conferir. */
enum Presenca: string
{
    case Trabalhou = 'trabalhou';
    case Faltou = 'faltou';

    public function rotulo(): string
    {
        return match ($this) {
            self::Trabalhou => 'Trabalhou',
            self::Faltou => 'Faltou',
        };
    }
}
