<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

final readonly class LinhaCustoFixo
{
    /**
     * @param  string  $origem  'conta', 'depreciacao' ou 'equipe'
     */
    public function __construct(
        public string $nome,
        public ?string $categoria,
        public BigDecimal $valorMensal,
        public string $origem,
    ) {}
}
