<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

final readonly class ResultadoFicha
{
    /** Escala do custo por unidade base de preparação (ex.: 0,0032985/ml precisa de mais de 6 casas). */
    public const ESCALA_UNITARIO = 10;

    /**
     * @param  list<LinhaFicha>  $linhas
     * @param  list<string>  $itensSemCusto  nomes dos insumos sem custo, inclusive dentro de sub-receitas
     * @param  list<string>  $itensProjetados  nomes dos insumos com custo projetado (ainda sem compra), idem
     */
    public function __construct(
        public BigDecimal $custoLote,
        public BigDecimal $rendimentoBase,
        public Unidade $unidadeBase,
        public array $linhas,
        public bool $incompleto,
        public array $itensSemCusto,
        public array $itensProjetados = [],
    ) {}

    public function custoUnitarioBase(): BigDecimal
    {
        return $this->custoLote->dividedBy($this->rendimentoBase, self::ESCALA_UNITARIO, RoundingMode::HalfUp);
    }

    /**
     * Custo de uma quantidade (em unidade base) desta preparação: qtd × custo_lote ÷ rendimento,
     * dividindo por último para não arredondar o custo unitário antes.
     */
    public function custoDe(BigNumber|int|string $qtdBase): BigDecimal
    {
        return BigDecimal::of($qtdBase)
            ->multipliedBy($this->custoLote)
            ->dividedBy($this->rendimentoBase, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);
    }
}
