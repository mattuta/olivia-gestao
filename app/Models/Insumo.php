<?php

namespace App\Models;

use App\Domain\Custos\DadosEmbalagem;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\Unidade;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LogicException;

#[Fillable(['nome', 'categoria_insumo_id', 'unidade_base', 'densidade', 'ativo', 'observacoes', 'custo_projetado', 'preco_projetado', 'embalagem_projetada_id'])]
class Insumo extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::deleting(function (Insumo $insumo) {
            if ($insumo->usadoEmFicha()) {
                throw new LogicException("O insumo \"{$insumo->nome}\" é usado em fichas e não pode ser excluído; desative-o.");
            }

            if ($insumo->movimentosEstoque()->exists() || $insumo->inventarioItens()->exists()) {
                throw new LogicException("O insumo \"{$insumo->nome}\" tem movimentos de estoque ou inventário e não pode ser excluído; desative-o.");
            }
        });
    }

    protected function casts(): array
    {
        return [
            'unidade_base' => Unidade::class,
            'densidade' => 'decimal:4',
            'custo_unitario_atual' => 'decimal:6',
            'custo_projetado' => 'decimal:6',
            'preco_projetado' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Embalagem, $this> */
    public function embalagemProjetada(): BelongsTo
    {
        return $this->belongsTo(Embalagem::class, 'embalagem_projetada_id');
    }

    /** @return BelongsTo<CategoriaInsumo, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaInsumo::class, 'categoria_insumo_id');
    }

    /** @return HasMany<Embalagem, $this> */
    public function embalagens(): HasMany
    {
        return $this->hasMany(Embalagem::class);
    }

    /** @return HasMany<CompraItem, $this> */
    public function compraItens(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }

    /** @return HasMany<MovimentoEstoque, $this> */
    public function movimentosEstoque(): HasMany
    {
        return $this->hasMany(MovimentoEstoque::class);
    }

    /** @return HasMany<InventarioItem, $this> */
    public function inventarioItens(): HasMany
    {
        return $this->hasMany(InventarioItem::class);
    }

    /**
     * Linhas de fichas que usam este insumo.
     *
     * @return MorphMany<Componente, $this>
     */
    public function usos(): MorphMany
    {
        return $this->morphMany(Componente::class, 'item');
    }

    public function usadoEmFicha(): bool
    {
        return $this->usos()->exists();
    }

    public function paraDadosCusto(): DadosInsumoCusto
    {
        return new DadosInsumoCusto($this->id, $this->nome, $this->unidade_base, $this->custo_unitario_atual, $this->usaCustoProjetado());
    }

    /** Sem compra registrada nem custo projetado: entra nas fichas como R$ 0 com aviso. */
    public function custoIncompleto(): bool
    {
        return $this->custo_unitario_atual === null;
    }

    /** O custo vigente é o projetado: há projeção e nenhuma compra (use withExists('compraItens') em listas). */
    public function usaCustoProjetado(): bool
    {
        if ($this->custo_projetado === null || $this->custo_unitario_atual === null) {
            return false;
        }

        return ! ($this->compra_itens_exists ?? $this->compraItens()->exists());
    }

    /**
     * Embalagens do insumo no formato do domínio, indexadas por id.
     *
     * @return array<int, DadosEmbalagem>
     */
    public function dadosEmbalagens(): array
    {
        return $this->embalagens()->get()
            ->mapWithKeys(fn (Embalagem $embalagem) => [$embalagem->id => $embalagem->paraDados()])
            ->all();
    }
}
