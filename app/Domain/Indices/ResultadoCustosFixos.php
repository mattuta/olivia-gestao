<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

final readonly class ResultadoCustosFixos
{
    /**
     * @param  list<LinhaCustoFixo>  $linhas  contas mensais/anuais vigentes e depreciação
     * @param  BigDecimal  $total  custos_fixos_mes (sem as eventuais)
     * @param  BigDecimal  $eventuais  contas eventuais do mês (fora da meta e do ponto de equilíbrio)
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $total,
        public BigDecimal $depreciacao,
        public BigDecimal $eventuais,
    ) {}
}
