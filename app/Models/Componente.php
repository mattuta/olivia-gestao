<?php

namespace App\Models;

use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoFichaService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Linha de ficha. Dono: preparação ou produto. Item: insumo ou preparação.
 */
#[Fillable(['dono_type', 'dono_id', 'item_type', 'item_id', 'quantidade', 'unidade', 'fator_correcao', 'ordem', 'observacao'])]
class Componente extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saved(fn () => app(CustoFichaService::class)->recalcularFichas());
        static::deleted(fn () => app(CustoFichaService::class)->recalcularFichas());
    }

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
            'unidade' => Unidade::class,
            'fator_correcao' => 'decimal:3',
            'ordem' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function dono(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    public function paraDados(): DadosComponente
    {
        return new DadosComponente(
            tipo: TipoItem::from($this->item_type),
            itemId: $this->item_id,
            quantidade: $this->quantidade,
            unidade: $this->unidade,
            fatorCorrecao: $this->fator_correcao ?? '1',
        );
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Componente “'.($this->item?->nome ?? $this->item_type.' '.$this->item_id).'” da ficha “'.($this->dono?->nome ?? $this->dono_type.' '.$this->dono_id).'”';
    }
}
