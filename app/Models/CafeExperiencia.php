<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Café do mês × método em que é servido. A ficha de venda é opcional: só dá o preço do livreto.
 */
#[Table('cafe_experiencias')]
#[Fillable(['cafe_especial_id', 'metodo_preparo_id', 'produto_id', 'ordem'])]
class CafeExperiencia extends Model
{
    /** @return BelongsTo<CafeEspecial, $this> */
    public function cafe(): BelongsTo
    {
        return $this->belongsTo(CafeEspecial::class, 'cafe_especial_id');
    }

    /** @return BelongsTo<MetodoPreparo, $this> */
    public function metodo(): BelongsTo
    {
        return $this->belongsTo(MetodoPreparo::class, 'metodo_preparo_id');
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }
}
