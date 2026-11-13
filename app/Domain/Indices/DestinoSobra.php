<?php

namespace App\Domain\Indices;

enum DestinoSobra: string
{
    case Descarte = 'descarte';
    case Consumo = 'consumo';
    case Reaproveitado = 'reaproveitado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Descarte => 'Descartado',
            self::Consumo => 'Consumo (funcionário)',
            self::Reaproveitado => 'Reaproveitado',
        };
    }
}
