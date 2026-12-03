<?php

namespace App\Domain\Vendas;

enum StatusVenda: string
{
    /** Reservado para comanda (fase 19b): no balcão a venda já nasce paga. */
    case Aberta = 'aberta';

    case Paga = 'paga';

    /** Cancelada com motivo: não entra em nada. */
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberta => 'Aberta',
            self::Paga => 'Paga',
            self::Cancelada => 'Cancelada',
        };
    }
}
