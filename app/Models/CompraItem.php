<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoInsumoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot, quantidade total e custo unitário são calculados ao salvar (CustoInsumoService); não são digitados.
 */
#[Table('compra_itens')]
#[Fillable(['compra_id', 'insumo_id', 'embalagem_id', 'qtd_embalagens', 'preco_total', 'validade'])]
class CompraItem extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saving(fn (CompraItem $item) => app(CustoInsumoService::class)->prepararItem($item));

        static::saved(function (CompraItem $item) {
            $servico = app(CustoInsumoService::class);
            $servico->atualizarCustoInsumo($item->insumo);

            if ($item->wasChanged('insumo_id') && $anterior = Insumo::find($item->getOriginal('insumo_id'))) {
                $servico->atualizarCustoInsumo($anterior);
            }
        });

        static::deleted(fn (CompraItem $item) => app(CustoInsumoService::class)->atualizarCustoInsumo($item->insumo));
    }

    protected function casts(): array
    {
        return [
            'qtd_embalagens' => 'decimal:3',
            'conteudo_base_snapshot' => 'decimal:3',
            'quantidade_total_base' => 'decimal:3',
            'preco_total' => 'decimal:2',
            'custo_unitario_base' => 'decimal:6',
            'validade' => 'date',
            'validade_encerrada_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<Compra, $this> */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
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

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Item da compra nº '.$this->compra_id.': '.($this->insumo?->nome ?? 'insumo '.$this->insumo_id);
    }
}
