<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('categorias_insumo')]
#[Fillable(['nome'])]
class CategoriaInsumo extends Model
{
    use RegistraAtividade;

    /** @return HasMany<Insumo, $this> */
    public function insumos(): HasMany
    {
        return $this->hasMany(Insumo::class);
    }
}
