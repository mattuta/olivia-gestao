<?php

namespace App\Domain\Custos;

enum PoliticaCusto: string
{
    case UltimaCompra = 'ultima_compra';
    case MediaPonderada = 'media_ponderada';

    public function rotulo(): string
    {
        return match ($this) {
            self::UltimaCompra => 'Última compra',
            self::MediaPonderada => 'Média ponderada (estoque)',
        };
    }
}
