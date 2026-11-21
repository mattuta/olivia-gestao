<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class Composicao
{
    /**
     * @param  list<FatiaComposicao>  $fatias  na ordem da ficha; custos adicionais no fim
     * @param  ?Unidade  $unidadeComum  unidade base de todos os componentes (null se misturam g, ml e un)
     * @param  ?BigDecimal  $quantidadeTotal  Σ qtd base dos componentes, só com unidade comum
     */
    public function __construct(
        public array $fatias,
        public BigDecimal $custoTotal,
        public ?Unidade $unidadeComum,
        public ?BigDecimal $quantidadeTotal,
    ) {}
}
