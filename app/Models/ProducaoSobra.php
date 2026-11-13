<?php

namespace App\Models;

use App\Domain\Indices\DadosSobra;
use App\Domain\Indices\DestinoSobra;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Produção do dia de um item feito antes de abrir e o que sobrou. Guarda o custo unitário do produto no dia.
 */
#[Table('producao_sobras')]
#[Fillable(['fechamento_diario_id', 'produto_id', 'produzido', 'sobra', 'destino', 'custo_unitario'])]
class ProducaoSobra extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saving(function (ProducaoSobra $sobra) {
            if (! $sobra->exists || $sobra->isDirty('produto_id')) {
                $sobra->custo_unitario = $sobra->produto?->custo_unitario ?? '0';
            }
        });
    }

    protected function casts(): array
    {
        return [
            'produzido' => 'decimal:3',
            'sobra' => 'decimal:3',
            'destino' => DestinoSobra::class,
            'custo_unitario' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function paraDados(): DadosSobra
    {
        return new DadosSobra($this->produto->nome, (string) $this->sobra, (string) $this->custo_unitario, $this->destino);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Produção/sobra do fechamento '.(FechamentoDiario::find($this->fechamento_diario_id)?->data?->format('d/m/Y') ?? 'nº '.$this->fechamento_diario_id).': '.($this->produto?->nome ?? 'produto '.$this->produto_id);
    }
}
