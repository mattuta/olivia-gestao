<?php

namespace App\Models;

use App\Models\Concerns\RegistraAtividade;
use App\Services\AcompanhamentoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quantidade vendida de um produto no dia. Alimenta o período de venda automático do mês (mix da fase 4).
 */
#[Table('fechamento_vendas')]
#[Fillable(['fechamento_diario_id', 'produto_id', 'quantidade'])]
class FechamentoVenda extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        $sincronizar = fn (FechamentoVenda $venda) => app(AcompanhamentoService::class)->sincronizarMix($venda->fechamento->data);

        static::saved($sincronizar);
        static::deleted($sincronizar);
    }

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<FechamentoDiario, $this> */
    public function fechamento(): BelongsTo
    {
        return $this->belongsTo(FechamentoDiario::class, 'fechamento_diario_id');
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Venda do fechamento '.($this->fechamento?->data?->format('d/m/Y') ?? 'nº '.$this->fechamento_diario_id).': '.($this->produto?->nome ?? 'produto '.$this->produto_id);
    }
}
