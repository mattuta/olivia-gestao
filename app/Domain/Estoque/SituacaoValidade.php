<?php

namespace App\Domain\Estoque;

enum SituacaoValidade: string
{
    case Vencido = 'vencido';
    case VenceHoje = 'vence_hoje';
    case Vencendo = 'vencendo';
    case Ok = 'ok';

    public function rotulo(int $dias): string
    {
        return match ($this) {
            self::Vencido => $dias === -1 ? 'Venceu ontem' : 'Vencido há '.abs($dias).' dias',
            self::VenceHoje => 'Vence hoje',
            self::Vencendo => $dias === 1 ? 'Vence amanhã' : "Vence em {$dias} dias",
            self::Ok => "Vence em {$dias} dias",
        };
    }

    /** Cor do selo (Filament). */
    public function cor(): string
    {
        return match ($this) {
            self::Vencido => 'danger',
            self::VenceHoje, self::Vencendo => 'warning',
            self::Ok => 'success',
        };
    }

    public function avisa(): bool
    {
        return $this !== self::Ok;
    }
}
