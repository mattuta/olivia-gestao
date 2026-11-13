<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Seção do rascunho do cardápio (Bebidas quentes, Salgados…).
 */
#[Table('cardapio_secoes')]
#[Fillable(['nome', 'ordem'])]
class CardapioSecao extends Model
{
    /** @return HasMany<CardapioItem, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(CardapioItem::class)->orderBy('ordem');
    }
}
