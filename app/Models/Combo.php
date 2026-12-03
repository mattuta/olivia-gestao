<?php

namespace App\Models;

use App\Domain\Custos\CalculadoraCombo;
use App\Domain\Custos\DadosCombo;
use App\Domain\Custos\ResultadoCombo;
use App\Models\Concerns\RegistraAtividade;
use App\Services\CustoFichaService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Produtos vendidos juntos por um preço só. Só análise: não entra nos fechamentos nem no estoque.
 * O custo é o vigente das fichas, calculado a cada consulta.
 */
#[Fillable(['nome', 'preco_venda', 'cmv_alvo', 'ativo', 'observacoes'])]
class Combo extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::deleting(function (Combo $combo) {
            if (VendaItem::query()->where('combo_id', $combo->id)->exists()) {
                throw new LogicException("O combo \"{$combo->nome}\" tem vendas no PDV e não pode ser excluído; desative-o.");
            }
        });
    }

    protected function casts(): array
    {
        return [
            'preco_venda' => 'decimal:2',
            'cmv_alvo' => 'decimal:4',
            'ativo' => 'boolean',
        ];
    }

    /** @return HasMany<ComboItem, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(ComboItem::class)->orderBy('ordem');
    }

    public function paraDados(): DadosCombo
    {
        return new DadosCombo(
            nome: $this->nome,
            precoVenda: $this->preco_venda ?? '0',
            cmvAlvo: $this->cmv_alvo,
            itens: $this->itens->map(fn (ComboItem $item) => $item->produto->paraItemCombo($item->quantidade))->all(),
        );
    }

    public function calcular(): ResultadoCombo
    {
        return CalculadoraCombo::calcular($this->paraDados(), app(CustoFichaService::class)->taxasVenda());
    }
}
