<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('vendas_periodo')]
#[Fillable(['periodo_venda_id', 'produto_id', 'quantidade'])]
class VendaPeriodo extends Model
{
    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<PeriodoVenda, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoVenda::class, 'periodo_venda_id');
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }
}
