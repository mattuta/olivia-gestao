<?php

namespace App\Domain\Indices;

enum Recorrencia: string
{
    /** Valor cheio todo mês. */
    case Mensal = 'mensal';

    /** Valor ÷ 12 por mês (alvará, extintor). */
    case Anual = 'anual';

    /** Não entra na meta nem no ponto de equilíbrio; só no realizado. */
    case Eventual = 'eventual';

    public function rotulo(): string
    {
        return match ($this) {
            self::Mensal => 'Mensal',
            self::Anual => 'Anual (÷ 12)',
            self::Eventual => 'Eventual',
        };
    }
}
