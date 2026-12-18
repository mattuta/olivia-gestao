<?php

namespace App\Models;

use App\Domain\Vendas\DadosItemVenda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item vendido: um produto, um combo ou um avulso (descrição digitada), com cópia do preço, do custo e (no combo) da composição na hora da venda.
 */
#[Table('venda_itens')]
#[Fillable(['venda_id', 'produto_id', 'combo_id', 'descricao', 'quantidade', 'preco_unitario', 'desconto', 'desconto_rateado', 'valor', 'custo_unitario', 'composicao', 'observacao', 'ordem', 'pago_em'])]
class VendaItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
            'preco_unitario' => 'decimal:2',
            'desconto' => 'decimal:2',
            'desconto_rateado' => 'decimal:2',
            'valor' => 'decimal:2',
            'custo_unitario' => 'decimal:6',
            'composicao' => 'array',
            'pago_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<Venda, $this> */
    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class);
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    /** @return BelongsTo<Combo, $this> */
    public function combo(): BelongsTo
    {
        return $this->belongsTo(Combo::class);
    }

    public function nome(): string
    {
        return $this->produto?->nome ?? $this->combo?->nome ?? $this->descricao ?? '';
    }

    /** Item avulso: sem produto nem combo, só descrição e preço. */
    public function ehAvulso(): bool
    {
        return $this->produto_id === null && $this->combo_id === null;
    }

    public function paraDados(): DadosItemVenda
    {
        $composicao = [];

        foreach ($this->composicao ?? [] as $linha) {
            $composicao[(int) $linha['produto_id']] = (string) $linha['quantidade'];
        }

        return new DadosItemVenda(
            nome: $this->nome(),
            quantidade: (string) $this->quantidade,
            precoUnitario: (string) $this->preco_unitario,
            desconto: (string) $this->desconto,
            produtoId: $this->produto_id,
            composicao: $composicao,
            avulso: $this->ehAvulso(),
        );
    }
}
