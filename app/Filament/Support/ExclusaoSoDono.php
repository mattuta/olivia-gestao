<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Cadastro do dia a dia que o colaborador lança e corrige, mas só o dono exclui.
 */
trait ExclusaoSoDono
{
    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }
}
