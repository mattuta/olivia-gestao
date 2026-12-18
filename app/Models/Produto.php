<?php

namespace App\Models;

use App\Domain\Custos\DadosItemCombo;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\StatusCmv;
use App\Domain\Vendas\SetorPreparo;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoFichaService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Ficha de venda (item do cardápio).
 */
#[Fillable(['nome', 'categoria', 'subcategoria', 'setor_preparo', 'porcao_descricao', 'rendimento', 'preco_venda', 'cmv_alvo', 'modo_preparo', 'foto', 'ativo', 'no_cardapio', 'eh_porcao', 'producao_antecipada', 'validade_dias'])]
class Produto extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saved(function (Produto $produto) {
            if ($produto->wasRecentlyCreated || $produto->wasChanged(['rendimento', 'preco_venda', 'cmv_alvo'])) {
                app(CustoFichaService::class)->recalcularProdutos();
            }
        });

        // Componentes são polimórficos (sem FK): remove junto
        static::deleting(function (Produto $produto) {
            if ($produto->temVendas()) {
                throw new LogicException("O produto \"{$produto->nome}\" tem vendas lançadas e não pode ser excluído; desative-o.");
            }

            if ($produto->emCombos()) {
                throw new LogicException("O produto \"{$produto->nome}\" está em combo e não pode ser excluído; tire-o do combo ou desative-o.");
            }

            $produto->componentes()->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'rendimento' => 'decimal:3',
            'preco_venda' => 'decimal:2',
            'cmv_alvo' => 'decimal:4',
            'custo_unitario' => 'decimal:6',
            'cmv_percentual' => 'decimal:4',
            'status_cmv' => StatusCmv::class,
            'custo_incompleto' => 'boolean',
            'ativo' => 'boolean',
            'no_cardapio' => 'boolean',
            'setor_preparo' => SetorPreparo::class,
            'eh_porcao' => 'boolean',
            'producao_antecipada' => 'boolean',
        ];
    }

    /** @return MorphMany<Componente, $this> */
    public function componentes(): MorphMany
    {
        return $this->morphMany(Componente::class, 'dono')->orderBy('ordem');
    }

    /** @return HasMany<CustoAdicional, $this> */
    public function custosAdicionais(): HasMany
    {
        return $this->hasMany(CustoAdicional::class);
    }

    /**
     * Cópia da ficha com outro nome (variação de sabor): dados, componentes e custos adicionais.
     * Vendas, combos e cardápio não vão junto. O custo é recalculado uma vez no fim.
     */
    public function duplicar(string $nome, bool $ativo): Produto
    {
        return DB::transaction(function () use ($nome, $ativo) {
            $copia = $this->replicate(['custo_unitario', 'cmv_percentual', 'status_cmv', 'custo_incompleto']);
            $copia->fill(['nome' => $nome, 'ativo' => $ativo, 'no_cardapio' => false])->save();

            // sem os eventos de cada linha (cada um recalcularia todas as fichas)
            Model::withoutEvents(function () use ($copia) {
                foreach ($this->componentes as $componente) {
                    $componente->replicate()->fill(['dono_id' => $copia->id])->save();
                }

                foreach ($this->custosAdicionais as $custo) {
                    $custo->replicate()->fill(['produto_id' => $copia->id])->save();
                }
            });

            app(CustoFichaService::class)->recalcularFichas();

            return $copia->refresh();
        });
    }

    /** @return HasMany<VendaPeriodo, $this> */
    public function vendas(): HasMany
    {
        return $this->hasMany(VendaPeriodo::class);
    }

    /** Vendas em período, em fechamento do dia ou sobra lançada: não pode ser excluído, só desativado. */
    public function temVendas(): bool
    {
        return $this->vendas()->exists()
            || FechamentoVenda::query()->where('produto_id', $this->id)->exists()
            || ProducaoSobra::query()->where('produto_id', $this->id)->exists()
            || VendaItem::query()->where('produto_id', $this->id)->exists();
    }

    public function emCombos(): bool
    {
        return ComboItem::query()->where('produto_id', $this->id)->exists();
    }

    /** Este produto como item de combo, com o custo e o preço vigentes (caches recalculados em cascata). */
    public function paraItemCombo(string $quantidade): DadosItemCombo
    {
        return new DadosItemCombo(
            nome: $this->nome,
            quantidade: $quantidade,
            custoUnitario: $this->custo_unitario ?? '0',
            precoVenda: $this->preco_venda ?? '0',
            incompleto: (bool) $this->custo_incompleto,
        );
    }

    public function paraDados(): DadosProduto
    {
        return new DadosProduto(
            id: $this->id,
            nome: $this->nome,
            rendimento: $this->rendimento ?? '1',
            precoVenda: $this->preco_venda ?? '0',
            cmvAlvo: $this->cmv_alvo,
            componentes: $this->componentes->map(fn (Componente $componente) => $componente->paraDados())->all(),
            custosAdicionais: $this->custosAdicionais->map(fn (CustoAdicional $adicional) => $adicional->paraDados())->all(),
        );
    }
}
