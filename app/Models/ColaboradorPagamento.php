<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pagamento fechado do mês (competência "Y-m"), com cópia do cálculo em `detalhes`. Trava os turnos e lançamentos do mês.
 */
#[Table('colaborador_pagamentos')]
#[Fillable(['colaborador_id', 'competencia', 'data_pagamento', 'meio', 'base', 'extras', 'descontos', 'total', 'detalhes', 'observacoes', 'user_id'])]
class ColaboradorPagamento extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'data_pagamento' => 'date',
            'base' => 'decimal:2',
            'extras' => 'decimal:2',
            'descontos' => 'decimal:2',
            'total' => 'decimal:2',
            'detalhes' => 'array',
        ];
    }

    /** @return BelongsTo<Colaborador, $this> */
    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** "12/2026" */
    public function rotuloCompetencia(): string
    {
        [$ano, $mes] = explode('-', $this->competencia);

        return "{$mes}/{$ano}";
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Pagamento de '.$this->rotuloCompetencia().' de “'.($this->colaborador?->nome ?? 'colaborador '.$this->colaborador_id).'”';
    }
}
