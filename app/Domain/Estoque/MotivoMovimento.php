<?php

namespace App\Domain\Estoque;

enum MotivoMovimento: string
{
    case Perda = 'perda';
    case ConsumoInterno = 'consumo_interno';
    case Doacao = 'doacao';
    case Correcao = 'correcao';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Perda => 'Perda / vencimento',
            self::ConsumoInterno => 'Consumo interno',
            self::Doacao => 'Doação / brinde',
            self::Correcao => 'Correção',
            self::Outro => 'Outro',
        };
    }

    /** @return array<string, string> */
    public static function opcoes(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $motivo) => [$motivo->value => $motivo->rotulo()])->all();
    }
}
