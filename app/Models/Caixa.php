<?php

namespace App\Models;

use App\Domain\Vendas\ConferenciaCaixa;
use App\Domain\Vendas\ResultadoConferencia;
use App\Domain\Vendas\StatusVenda;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Turno do PDV: abre com fundo de troco, recebe vendas, sangrias e suprimentos e fecha com o dinheiro contado.
 * O dia do caixa é a data de abertura.
 */
#[Fillable(['aberto_em', 'fechado_em', 'user_abertura_id', 'user_fechamento_id', 'fundo_troco', 'dinheiro_contado', 'fechamento_diario_id', 'observacoes'])]
class Caixa extends Model
{
    use RegistraAtividade;

    protected function casts(): array
    {
        return [
            'aberto_em' => 'datetime',
            'fechado_em' => 'datetime',
            'fundo_troco' => 'decimal:2',
            'dinheiro_contado' => 'decimal:2',
        ];
    }

    /** O caixa aberto agora (um por vez), se houver. */
    public static function aberto(): ?self
    {
        return static::query()->whereNull('fechado_em')->latest('aberto_em')->first();
    }

    /** @param  Builder<Caixa>  $query */
    public function scopeDoDia(Builder $query, string $data): void
    {
        $query->whereDate('aberto_em', $data);
    }

    public function estaAberto(): bool
    {
        return $this->fechado_em === null;
    }

    public function descricaoNoRegistro(): string
    {
        return 'Caixa de '.$this->aberto_em?->format('d/m/Y H:i');
    }

    /** @return HasMany<CaixaMovimento, $this> */
    public function movimentos(): HasMany
    {
        return $this->hasMany(CaixaMovimento::class);
    }

    /** @return HasMany<Venda, $this> */
    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class);
    }

    /** @return BelongsTo<FechamentoDiario, $this> */
    public function fechamento(): BelongsTo
    {
        return $this->belongsTo(FechamentoDiario::class, 'fechamento_diario_id');
    }

    /** @return BelongsTo<User, $this> */
    public function abertoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_abertura_id');
    }

    /** @return BelongsTo<User, $this> */
    public function fechadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_fechamento_id');
    }

    /** Dinheiro esperado na gaveta e diferença para o contado (contado opcional, para a prévia ao fechar). */
    public function conferencia(?string $contado = null): ResultadoConferencia
    {
        $meioDinheiro = Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID);

        $dinheiro = $meioDinheiro === null ? [] : VendaPagamento::query()
            ->where('meio_pagamento_id', $meioDinheiro)
            // conta de mesa paga em partes: o dinheiro de cada parte já está na gaveta
            ->whereHas('venda', fn (Builder $venda) => $venda->where('caixa_id', $this->id)->where('status', '!=', StatusVenda::Cancelada))
            ->pluck('valor')
            ->all();

        $movimentos = $this->movimentos()->get();

        return ConferenciaCaixa::calcular(
            fundoTroco: $this->fundo_troco ?? '0',
            pagamentosDinheiro: $dinheiro,
            suprimentos: $movimentos->where('tipo', CaixaMovimento::SUPRIMENTO)->pluck('valor')->all(),
            sangrias: $movimentos->where('tipo', CaixaMovimento::SANGRIA)->pluck('valor')->all(),
            contado: $contado ?? $this->dinheiro_contado,
        );
    }
}
