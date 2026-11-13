<?php

namespace App\Models;

use App\Services\EstoqueService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma linha da contagem: N embalagens (ou quantidade solta na unidade base) de um insumo.
 * Snapshot do conteúdo e quantidade base são calculados ao salvar; o custo é gravado ao fechar o inventário.
 */
#[Table('inventario_itens')]
#[Fillable(['inventario_id', 'insumo_id', 'embalagem_id', 'quantidade'])]
class InventarioItem extends Model
{
    protected static function booted(): void
    {
        static::saving(fn (InventarioItem $item) => app(EstoqueService::class)->prepararItem($item));
        static::deleting(fn (InventarioItem $item) => app(EstoqueService::class)->garantirAberto($item->inventario));
    }

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
            'conteudo_base_snapshot' => 'decimal:3',
            'quantidade_base' => 'decimal:3',
            'custo_unitario_base' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<Inventario, $this> */
    public function inventario(): BelongsTo
    {
        return $this->belongsTo(Inventario::class);
    }

    /** @return BelongsTo<Insumo, $this> */
    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class);
    }

    /** @return BelongsTo<Embalagem, $this> */
    public function embalagem(): BelongsTo
    {
        return $this->belongsTo(Embalagem::class);
    }
}
