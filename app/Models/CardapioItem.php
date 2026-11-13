<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Produto no rascunho do cardápio. preco_planejado null = mantém o preço atual.
 */
#[Table('cardapio_itens')]
#[Fillable(['cardapio_secao_id', 'produto_id', 'preco_planejado', 'ordem'])]
class CardapioItem extends Model
{
    protected function casts(): array
    {
        return [
            'preco_planejado' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<CardapioSecao, $this> */
    public function secao(): BelongsTo
    {
        return $this->belongsTo(CardapioSecao::class, 'cardapio_secao_id');
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }
}
