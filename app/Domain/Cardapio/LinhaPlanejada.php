<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\StatusCmv;
use Brick\Math\BigDecimal;

/**
 * Item do rascunho calculado com o preço que vai valer (planejado, ou o atual).
 */
final readonly class LinhaPlanejada
{
    public function __construct(
        public ItemPlanejado $item,
        public ?BigDecimal $preco,
        public ?BigDecimal $cmvPercentual,
        public ?BigDecimal $precoSugerido,
        public ?BigDecimal $margemContribuicao,
        public StatusCmv $status,
        public bool $mudaPreco,
    ) {}

    /** Produto inativo hoje que o rascunho coloca no cardápio. */
    public function entra(): bool
    {
        return ! $this->item->ativoHoje;
    }
}
