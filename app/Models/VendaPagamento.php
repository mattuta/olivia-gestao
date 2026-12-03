<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parte da venda paga num meio. `valor_recebido` só no dinheiro (troco = recebido − valor).
 */
#[Table('venda_pagamentos')]
#[Fillable(['venda_id', 'meio_pagamento_id', 'valor', 'valor_recebido'])]
class VendaPagamento extends Model
{
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'valor_recebido' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Venda, $this> */
    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class);
    }

    /** @return BelongsTo<MeioPagamento, $this> */
    public function meio(): BelongsTo
    {
        return $this->belongsTo(MeioPagamento::class, 'meio_pagamento_id');
    }
}
