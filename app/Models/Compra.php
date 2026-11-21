<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoInsumoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['data', 'fornecedor_id', 'chave_acesso', 'observacoes'])]
class Compra extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        // A data define qual é a "última compra" de cada insumo
        static::updated(function (Compra $compra) {
            if ($compra->wasChanged('data')) {
                $compra->itens()->with('insumo')->get()
                    ->each(fn (CompraItem $item) => app(CustoInsumoService::class)->atualizarCustoInsumo($item->insumo));
            }
        });

        // Exclui item a item para disparar o recálculo de custo (o cascade do banco não dispara eventos)
        static::deleting(fn (Compra $compra) => $compra->itens()->get()->each->delete());
    }

    protected function casts(): array
    {
        return [
            'data' => 'date',
        ];
    }

    /** @return BelongsTo<Fornecedor, $this> */
    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    /** @return HasMany<CompraItem, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }
}
