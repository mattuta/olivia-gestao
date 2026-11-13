<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('fechamento_pagamentos')]
#[Fillable(['fechamento_diario_id', 'meio_pagamento_id', 'valor'])]
class FechamentoPagamento extends Model
{
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<MeioPagamento, $this> */
    public function meioPagamento(): BelongsTo
    {
        return $this->belongsTo(MeioPagamento::class);
    }
}
