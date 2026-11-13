<?php

namespace App\Domain\Estoque;

/** Só inventário fechado entra no saldo e no CMV real; ao fechar, o custo de cada insumo na data é gravado. */
enum StatusInventario: string
{
    case Aberto = 'aberto';
    case Fechado = 'fechado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Em contagem',
            self::Fechado => 'Fechado',
        };
    }
}
