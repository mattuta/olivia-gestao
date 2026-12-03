<?php

namespace App\Filament\Support;

use App\Models\Configuracao;

/**
 * Tela do PDV: só existe com o PDV ligado (some do menu e o endereço direto devolve 403).
 */
trait SoComPdv
{
    public static function canAccess(): bool
    {
        return auth()->check() && Configuracao::pdvAtivo();
    }
}
