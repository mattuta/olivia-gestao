<?php

namespace App\Models;

use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\Unidade;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoFichaService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Table('preparacoes')]
#[Fillable(['nome', 'descricao', 'modo_preparo', 'rendimento_qtd', 'rendimento_unidade', 'ativo', 'validade_dias'])]
class Preparacao extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saved(function (Preparacao $preparacao) {
            if ($preparacao->wasRecentlyCreated || $preparacao->wasChanged(['rendimento_qtd', 'rendimento_unidade'])) {
                app(CustoFichaService::class)->recalcularFichas();
            }
        });

        static::deleting(function (Preparacao $preparacao) {
            if ($preparacao->emUso()) {
                throw new LogicException("A preparação \"{$preparacao->nome}\" é usada em outra ficha e não pode ser excluída; desative-a.");
            }

            // Componentes são polimórficos (sem FK): remove junto
            $preparacao->componentes()->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'rendimento_qtd' => 'decimal:3',
            'rendimento_unidade' => Unidade::class,
            'custo_lote' => 'decimal:6',
            'custo_unitario_base' => 'decimal:10',
            'custo_incompleto' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    /** @return MorphMany<Componente, $this> */
    public function componentes(): MorphMany
    {
        return $this->morphMany(Componente::class, 'dono')->orderBy('ordem');
    }

    /**
     * Linhas de outras fichas que usam esta preparação.
     *
     * @return MorphMany<Componente, $this>
     */
    public function usos(): MorphMany
    {
        return $this->morphMany(Componente::class, 'item');
    }

    public function emUso(): bool
    {
        return $this->usos()->exists();
    }

    /**
     * Cópia da receita com outro nome (variação): dados e componentes.
     * Usos em outras fichas e lotes feitos não vão junto. O custo é recalculado uma vez no fim.
     */
    public function duplicar(string $nome): Preparacao
    {
        return DB::transaction(function () use ($nome) {
            $copia = $this->replicate(['custo_lote', 'custo_unitario_base', 'custo_incompleto']);
            $copia->fill(['nome' => $nome])->save();

            // sem os eventos de cada linha (cada um recalcularia todas as fichas)
            Model::withoutEvents(function () use ($copia) {
                foreach ($this->componentes as $componente) {
                    $componente->replicate()->fill(['dono_id' => $copia->id])->save();
                }
            });

            app(CustoFichaService::class)->recalcularFichas();

            return $copia->refresh();
        });
    }

    public function paraDados(): DadosPreparacao
    {
        return new DadosPreparacao(
            id: $this->id,
            nome: $this->nome,
            rendimentoQtd: $this->rendimento_qtd,
            rendimentoUnidade: $this->rendimento_unidade,
            componentes: $this->componentes->map(fn (Componente $componente) => $componente->paraDados())->all(),
        );
    }
}
