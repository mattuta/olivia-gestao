<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Período com as quantidades vendidas de cada produto (base do CMV geral teórico).
 */
#[Table('periodos_venda')]
#[Fillable(['nome', 'data_inicio', 'data_fim', 'observacoes', 'automatico'])]
class PeriodoVenda extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'automatico' => 'boolean',
        ];
    }

    /** @return HasMany<VendaPeriodo, $this> */
    public function vendas(): HasMany
    {
        return $this->hasMany(VendaPeriodo::class);
    }
}
