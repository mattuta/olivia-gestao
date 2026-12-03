<?php

namespace App\Domain\Vendas;

/** Situação de uma mesa do mapa do salão (seção 15.6, fase 19d). Calculada, nunca guardada. */
enum SituacaoMesa: string
{
    case Livre = 'livre';

    /** Tem conta aberta. */
    case Ocupada = 'ocupada';

    /** Reservada para hoje e ainda sem conta. */
    case Reservada = 'reservada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Livre => 'Livre',
            self::Ocupada => 'Ocupada',
            self::Reservada => 'Reservada',
        };
    }
}
