<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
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
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'aberto' => 'boolean',
        ];
    }
}
