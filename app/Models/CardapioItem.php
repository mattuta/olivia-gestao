<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item do rascunho do cardápio: produto (produto_id) ou ideia sem ficha (nome_ideia, custo_estimado null = a definir).
 * preco_planejado null = mantém o preço atual; quantidade_dia = mix estimado (null = fora do mix).
 */
#[Table('cardapio_itens')]
#[Fillable(['cardapio_secao_id', 'produto_id', 'nome_ideia', 'custo_estimado', 'preco_planejado', 'quantidade_dia', 'ordem'])]
class CardapioItem extends Model
{
    protected function casts(): array
    {
        return [
            'preco_planejado' => 'decimal:2',
            'custo_estimado' => 'decimal:6',
            'quantidade_dia' => 'decimal:3',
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
