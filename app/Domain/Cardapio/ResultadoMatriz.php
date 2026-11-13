<?php

namespace App\Domain\Cardapio;

use Brick\Math\BigDecimal;

final readonly class ResultadoMatriz
{
    /**
     * @param  list<ItemMatriz>  $itens
     * @param  ?BigDecimal  $limitePopularidade  70% da participação média (0,7 ÷ nº de itens)
     * @param  ?BigDecimal  $margemMedia  margem unitária média ponderada (Σ margem ÷ Σ quantidade)
     */
    public function __construct(
        public array $itens,
        public ?BigDecimal $limitePopularidade,
        public ?BigDecimal $margemMedia,
    ) {}
}
