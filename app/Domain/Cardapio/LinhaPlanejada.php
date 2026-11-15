<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\StatusCmv;
use Brick\Math\BigDecimal;

/**
 * Item do rascunho calculado com o preço que vai valer (planejado, ou o atual).
 * $status null = ideia com custo a definir (sem CMV, fora das médias e do mix).
 */
final readonly class LinhaPlanejada
{
    public function __construct(
        public ItemPlanejado $item,
        public ?BigDecimal $preco,
        public ?BigDecimal $cmvPercentual,
        public ?BigDecimal $precoSugerido,
        public ?BigDecimal $margemContribuicao,
        public ?StatusCmv $status,
        public bool $mudaPreco,
        public ?BigDecimal $quantidadeDia = null,
    ) {}

    /** Produto inativo hoje que o rascunho coloca no cardápio (ideia não entra: não tem ficha). */
    public function entra(): bool
    {
        return ! $this->item->ideia && ! $this->item->ativoHoje;
    }

    public function custoADefinir(): bool
    {
        return $this->item->custoUnitario === null;
    }

    /** Tem quantidade no mix, mas falta preço ou custo para entrar na conta. */
    public function foraDoMix(): bool
    {
        return $this->quantidadeDia !== null && ($this->preco === null || $this->custoADefinir());
    }
}
