<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Dia fora da regra dos dias de funcionamento: feriado fechado ou dia extra aberto.
 */
#[Table('calendario_excecoes')]
#[Fillable(['data', 'aberto', 'motivo'])]
class CalendarioExcecao extends Model
{
    protected function casts(): array
    {
        return [
            'data' => 'date',
            'aberto' => 'boolean',
        ];
    }
}
