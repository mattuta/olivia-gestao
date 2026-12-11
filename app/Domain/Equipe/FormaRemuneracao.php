<?php

namespace App\Domain\Equipe;

enum FormaRemuneracao: string
{
    /** Valor por dia trabalhado. */
    case Diaria = 'diaria';

    /** Valor por hora trabalhada. */
    case Hora = 'hora';

    /** Valor fixo por mês. */
    case Mensal = 'mensal';

    public function rotulo(): string
    {
        return match ($this) {
            self::Diaria => 'Por diária',
            self::Hora => 'Por hora',
            self::Mensal => 'Mensal',
        };
    }

    /** "R$ 120,00 / diária" */
    public function sufixo(): string
    {
        return match ($this) {
            self::Diaria => '/ diária',
            self::Hora => '/ hora',
            self::Mensal => '/ mês',
        };
    }
}
