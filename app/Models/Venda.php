<?php

namespace App\Models;

use App\Domain\Vendas\DadosVendaDia;
use App\Domain\Vendas\DivisaoConta;
use App\Domain\Vendas\StatusVenda;
use App\Models\Concerns\RegistraAtividade;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Venda do PDV (controle interno, não fiscal). No balcão já nasce paga; cancelada não entra em nada.
 */
#[Fillable(['caixa_id', 'numero', 'mesa', 'status', 'subtotal', 'desconto', 'total', 'motivo_cancelamento', 'cancelada_por_id', 'user_id', 'pago_em'])]
class Venda extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'status' => StatusVenda::class,
            'subtotal' => 'decimal:2',
            'desconto' => 'decimal:2',
            'total' => 'decimal:2',
            'pago_em' => 'datetime',
        ];
    }

    public function descricaoNoRegistro(): string
    {
        return "Venda nº {$this->numero}".($this->mesa !== null ? " (mesa {$this->mesa})" : '');
    }

    /** Quanto já foi pago (sem o troco). */
    public function pago(): BigDecimal
    {
        return BigDecimal::sum(BigDecimal::zero()->toScale(2), ...$this->pagamentos->pluck('valor')->map(fn ($valor) => (string) $valor)->all());
    }

    public function restante(): BigDecimal
    {
        return DivisaoConta::restante((string) $this->total, $this->pagamentos->pluck('valor')->map(fn ($valor) => (string) $valor)->all());
    }

    /** @return BelongsTo<Caixa, $this> */
    public function caixa(): BelongsTo
    {
        return $this->belongsTo(Caixa::class);
    }

    /** @return HasMany<VendaItem, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(VendaItem::class)->orderBy('ordem');
    }

    /** @return HasMany<VendaPagamento, $this> */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(VendaPagamento::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function canceladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelada_por_id');
    }

    /** Como a venda entra na consolidação do dia (pagamentos pelo valor, já sem o troco). */
    public function paraDadosDia(): DadosVendaDia
    {
        $pagamentos = [];

        // mesa paga em partes: o mesmo meio pode aparecer mais de uma vez
        foreach ($this->pagamentos as $pagamento) {
            $pagamentos[$pagamento->meio_pagamento_id] = (string) BigDecimal::of($pagamentos[$pagamento->meio_pagamento_id] ?? '0')->plus($pagamento->valor)->toScale(2);
        }

        return new DadosVendaDia(
            status: $this->status,
            total: (string) $this->total,
            itens: $this->itens->map(fn (VendaItem $item) => $item->paraDados())->all(),
            pagamentos: $pagamentos,
        );
    }
}
