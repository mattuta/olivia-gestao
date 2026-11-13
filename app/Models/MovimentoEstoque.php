<?php

namespace App\Models;

use App\Domain\Estoque\MotivoMovimento;
use App\Domain\Estoque\TipoEvento;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoInsumoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada ou saída avulsa (perda, consumo interno, brinde…), na unidade base do insumo.
 * Compras e inventários não passam por aqui: entram no saldo direto das próprias tabelas.
 */
#[Table('movimentos_estoque')]
#[Fillable(['insumo_id', 'data', 'tipo', 'quantidade', 'motivo', 'observacoes'])]
class MovimentoEstoque extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        // Na média ponderada, o saldo pesa no custo médio da próxima compra
        static::saved(function (MovimentoEstoque $movimento) {
            $servico = app(CustoInsumoService::class);
            $servico->atualizarCustoInsumo($movimento->insumo);

            if ($movimento->wasChanged('insumo_id') && $anterior = Insumo::find($movimento->getOriginal('insumo_id'))) {
                $servico->atualizarCustoInsumo($anterior);
            }
        });

        static::deleted(fn (MovimentoEstoque $movimento) => app(CustoInsumoService::class)->atualizarCustoInsumo($movimento->insumo));
    }

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'tipo' => TipoEvento::class,
            'quantidade' => 'decimal:3',
            'motivo' => MotivoMovimento::class,
        ];
    }

    /** @return BelongsTo<Insumo, $this> */
    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Entrada/saída avulsa de '.($this->insumo?->nome ?? 'insumo '.$this->insumo_id).' em '.$this->data?->format('d/m/Y');
    }
}
