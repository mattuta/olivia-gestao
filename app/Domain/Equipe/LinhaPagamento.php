<?php

namespace App\Domain\Equipe;

use Brick\Math\BigDecimal;

final readonly class LinhaPagamento
{
    /**
     * @param  ?BigDecimal  $quantidade  dias, horas ou dias do mês (mensal proporcional); null = valor cheio
     * @param  BigDecimal  $unitario  R$ por diária, hora ou mês
     */
    public function __construct(
        public FormaRemuneracao $forma,
        public string $descricao,
        public ?BigDecimal $quantidade,
        public BigDecimal $unitario,
        public BigDecimal $valor,
    ) {}
}
