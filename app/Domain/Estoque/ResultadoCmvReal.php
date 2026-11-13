<?php

namespace App\Domain\Estoque;

use Brick\Math\BigDecimal;

final readonly class ResultadoCmvReal
{
    /**
     * @param  ?BigDecimal  $cmvPercentual  null sem faturamento
     * @param  ?BigDecimal  $diferenca  CMV real − CMV teórico (fração); null sem um dos dois
     * @param  list<LinhaConsumo>  $linhas  maior consumo em R$ primeiro
     */
    public function __construct(
        public BigDecimal $estoqueInicial,
        public BigDecimal $compras,
        public BigDecimal $estoqueFinal,
        public BigDecimal $cmvValor,
        public BigDecimal $faturamento,
        public ?BigDecimal $cmvPercentual,
        public ?BigDecimal $cmvTeorico,
        public ?BigDecimal $diferenca,
        public array $linhas,
    ) {}

    /** @return list<LinhaConsumo> */
    public function naoContadosNoFinal(): array
    {
        return array_values(array_filter($this->linhas, fn (LinhaConsumo $linha) => ! $linha->dados->contadoNoFinal));
    }

    /** @return list<LinhaConsumo> */
    public function naoContadosNoInicial(): array
    {
        return array_values(array_filter($this->linhas, fn (LinhaConsumo $linha) => ! $linha->dados->contadoNoInicial));
    }

    /** @return list<LinhaConsumo> */
    public function consumosNegativos(): array
    {
        return array_values(array_filter($this->linhas, fn (LinhaConsumo $linha) => $linha->consumoNegativo()));
    }
}
