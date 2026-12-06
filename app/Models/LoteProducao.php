<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Lote feito na casa (produto ou preparação) com a validade: entra nos avisos até ser marcado como acabou ou descartado.
 * A quantidade é só informativa (não há estoque de produto pronto).
 */
#[Table('lotes_producao')]
#[Fillable(['item_type', 'item_id', 'nome', 'quantidade', 'unidade', 'feito_em', 'validade', 'observacao', 'user_id'])]
class LoteProducao extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
            'feito_em' => 'date',
            'validade' => 'date',
            'encerrado_em' => 'datetime',
            'descartado' => 'boolean',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Lote de '.$this->nome.' feito em '.$this->feito_em?->format('d/m/Y');
    }
}
