<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class ResultadoCombo
{
    /**
     * @param  list<LinhaCombo>  $linhas
     * @param  ?BigDecimal  $desconto  1 − preço ÷ preço avulso (fração); null sem preço avulso
     * @param  ?BigDecimal  $cmvPercentual  fração; null sem preço de venda
     * @param  ?BigDecimal  $precoSugerido  custo ÷ CMV alvo; null sem alvo
     * @param  ?BigDecimal  $descontoMaximo  1 − preço sugerido ÷ preço avulso (≤ 0 = não cabe desconto); null sem preço avulso ou sem alvo
     * @param  BigDecimal  $margemAvulsa  margem dos mesmos produtos vendidos separados
     * @param  ?BigDecimal  $markup  preço ÷ custo; null sem custo
     * @param  list<string>  $itensSemCusto  produtos com custo incompleto
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $custo,
        public BigDecimal $precoAvulso,
        public BigDecimal $precoVenda,
        public ?BigDecimal $desconto,
        public BigDecimal $cmvAlvo,
        public ?BigDecimal $cmvPercentual,
        public StatusCmv $status,
        public ?BigDecimal $precoSugerido,
        public ?BigDecimal $descontoMaximo,
        public BigDecimal $margemContribuicao,
        public BigDecimal $margemAvulsa,
        public ?BigDecimal $markup,
        public bool $incompleto,
        public array $itensSemCusto,
    ) {}
}
