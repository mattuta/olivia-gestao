<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

final readonly class ResultadoProduto
{
    /**
     * @param  list<LinhaFicha>  $linhas
     * @param  list<string>  $itensSemCusto
     * @param  list<string>  $itensProjetados  insumos com custo projetado (ainda sem compra)
     * @param  ?BigDecimal  $cmvPercentual  fração (0.2387 = 23,87%); null sem preço de venda
     * @param  ?BigDecimal  $precoSugerido  custo ÷ CMV alvo; null sem alvo
     * @param  ?BigDecimal  $markup  preço ÷ custo; null sem custo
     */
    public function __construct(
        public array $linhas,
        public BigDecimal $custoComponentes,
        public BigDecimal $custoAdicionais,
        public BigDecimal $custoUnitario,
        public BigDecimal $precoVenda,
        public BigDecimal $cmvAlvo,
        public ?BigDecimal $cmvPercentual,
        public ?BigDecimal $precoSugerido,
        public BigDecimal $margemContribuicao,
        public ?BigDecimal $markup,
        public StatusCmv $status,
        public bool $incompleto,
        public array $itensSemCusto,
        public array $itensProjetados = [],
    ) {}
}
