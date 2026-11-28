<?php

namespace App\Models;

use App\Domain\Custos\CalculadoraEmbalagem;
use App\Domain\Custos\DadosEmbalagem;
use App\Domain\Custos\Unidade;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoInsumoService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Table('embalagens')]
#[Fillable(['insumo_id', 'nome', 'marca', 'quantidade_contida', 'unidade_contida', 'embalagem_filha_id', 'padrao_compra', 'ativo'])]
class Embalagem extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saved(function (Embalagem $embalagem) {
            // Só uma embalagem padrão de compra por insumo
            if ($embalagem->padrao_compra) {
                static::query()->where('insumo_id', $embalagem->insumo_id)->whereKeyNot($embalagem->id)->update(['padrao_compra' => false]);
            }

            app(CustoInsumoService::class)->recalcularEmbalagens($embalagem->insumo);
        });
        static::deleting(function (Embalagem $embalagem) {
            if ($embalagem->emUso()) {
                throw new LogicException("A embalagem \"{$embalagem->nome}\" está em uso e não pode ser excluída; desative-a.");
            }
        });
        static::deleted(fn (Embalagem $embalagem) => app(CustoInsumoService::class)->recalcularEmbalagens($embalagem->insumo));
    }

    protected function casts(): array
    {
        return [
            'quantidade_contida' => 'decimal:3',
            'unidade_contida' => Unidade::class,
            'conteudo_base' => 'decimal:3',
            'padrao_compra' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Insumo, $this> */
    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class);
    }

    /** @return BelongsTo<Embalagem, $this> */
    public function filha(): BelongsTo
    {
        return $this->belongsTo(Embalagem::class, 'embalagem_filha_id');
    }

    /**
     * Embalagens que contêm esta (ex.: a Caixa contém o Sachê).
     *
     * @return HasMany<Embalagem, $this>
     */
    public function maes(): HasMany
    {
        return $this->hasMany(Embalagem::class, 'embalagem_filha_id');
    }

    /** @return HasMany<CompraItem, $this> */
    public function compraItens(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }

    /** @return HasMany<InventarioItem, $this> */
    public function inventarioItens(): HasMany
    {
        return $this->hasMany(InventarioItem::class);
    }

    /** Usada em compra, inventário ou dentro de outra embalagem: não pode ser excluída, só desativada. */
    public function emUso(): bool
    {
        return $this->compraItens()->exists() || $this->inventarioItens()->exists() || $this->maes()->exists();
    }

    public function pendente(): bool
    {
        return $this->conteudo_base === null;
    }

    public function fraseConferencia(): string
    {
        return CalculadoraEmbalagem::fraseConferencia($this->id, $this->insumo->dadosEmbalagens(), $this->insumo->unidade_base);
    }

    /** Frase de conferência com a marca, para escolher a embalagem na compra e no inventário: "1 Caixa = 1 kg = 1000 g · Nestlé". */
    public function rotulo(): string
    {
        return $this->fraseConferencia().($this->marca ? " · {$this->marca}" : '');
    }

    public function paraDados(): DadosEmbalagem
    {
        return new DadosEmbalagem(
            id: $this->id,
            nome: $this->nome,
            quantidadeContida: $this->quantidade_contida,
            unidadeContida: $this->unidade_contida,
            filhaId: $this->embalagem_filha_id,
        );
    }

    /** Como aparece no registro de ações. */
    public function descricaoNoRegistro(): string
    {
        return 'Embalagem “'.$this->nome.($this->marca ? " · {$this->marca}" : '').'” de '.($this->insumo?->nome ?? 'insumo '.$this->insumo_id);
    }
}
