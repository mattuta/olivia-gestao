<?php

namespace App\Filament\Support;

/**
 * Tela ou cadastro só do dono: some do menu do colaborador e o endereço direto devolve 403.
 */
trait SoDono
{
    public static function canAccess(): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }
}
