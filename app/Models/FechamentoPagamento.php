<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('fechamento_pagamentos')]
#[Fillable(['fechamento_diario_id', 'meio_pagamento_id', 'valor'])]
class FechamentoPagamento extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<FechamentoDiario, $this> */
    public function fechamento(): BelongsTo
    {
        return $this->belongsTo(FechamentoDiario::class, 'fechamento_diario_id');
    }

    /** @return BelongsTo<MeioPagamento, $this> */
    public function meioPagamento(): BelongsTo
    {
        return $this->belongsTo(MeioPagamento::class);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Pagamento do fechamento '.(FechamentoDiario::find($this->fechamento_diario_id)?->data?->format('d/m/Y') ?? 'nº '.$this->fechamento_diario_id).': '.(MeioPagamento::find($this->meio_pagamento_id)?->nome ?? 'meio '.$this->meio_pagamento_id);
    }
}
