<?php

namespace App\Domain\Estoque;

use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\ConversorUnidade;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\TipoItem;
use Brick\Math\BigDecimal;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Explode a ficha de venda até os insumos (seção 10 de docs/02-dominio-e-calculos.md):
 * quanto de cada insumo (unidade base, com fator de correção) sai em 1 unidade vendida.
 * Preparação: a linha usa qtd_bruta ÷ rendimento_base do lote de cada componente dela, em cascata.
 * Contas em fração exata (BigRational); arredonda só no resultado, com a escala de razões.
 */
final class ExplosorFicha
{
    /**
     * @param  array<int|string, DadosPreparacao>  $preparacoes  indexadas por id
     * @param  array<int|string, DadosInsumoCusto>  $insumos  indexados por id (só a unidade base importa)
     */
    private function __construct(
        private readonly array $preparacoes,
        private readonly array $insumos,
    ) {}

    /**
     * @param  array<int|string, DadosPreparacao>  $preparacoes
     * @param  array<int|string, DadosInsumoCusto>  $insumos
     * @return array<int|string, BigDecimal> insumo_id → quantidade base por unidade do produto
     */
    public static function porUnidade(DadosProduto $produto, array $preparacoes, array $insumos): array
    {
        $rendimento = BigDecimal::of($produto->rendimento);

        if (! $rendimento->isPositive()) {
            throw CalculoInvalido::rendimentoInvalido($produto->nome);
        }

        $explosor = new self($preparacoes, $insumos);
        $consumo = [];

        foreach ($produto->componentes as $componente) {
            $explosor->somar($consumo, $componente, BigRational::of($rendimento)->reciprocal(), []);
        }

        return array_map(
            fn (BigRational $quantidade) => $quantidade->toScale(CalculadoraFicha::ESCALA_RAZAO, RoundingMode::HalfUp)->strippedOfTrailingZeros(),
            $consumo,
        );
    }

    /**
     * @param  array<int|string, BigRational>  $consumo
     * @param  list<int|string>  $pilha  preparações abertas (para detectar ciclo)
     */
    private function somar(array &$consumo, DadosComponente $componente, BigRational $multiplicador, array $pilha): void
    {
        $fator = BigDecimal::of($componente->fatorCorrecao);

        if ($componente->tipo === TipoItem::Insumo) {
            $insumo = $this->insumos[$componente->itemId] ?? throw new InvalidArgumentException("Insumo {$componente->itemId} não informado.");
            $qtd = $multiplicador->multipliedBy(
                ConversorUnidade::paraBase($componente->quantidade, $componente->unidade, $insumo->unidadeBase)->multipliedBy($fator),
            );

            $consumo[$componente->itemId] = ($consumo[$componente->itemId] ?? BigRational::zero())->plus($qtd);

            return;
        }

        $preparacao = $this->preparacoes[$componente->itemId] ?? throw new InvalidArgumentException("Preparação {$componente->itemId} não informada.");

        if (in_array($componente->itemId, $pilha, true)) {
            throw CalculoInvalido::cicloSubReceitas($preparacao->nome);
        }

        $rendimentoBase = ConversorUnidade::paraBase($preparacao->rendimentoQtd, $preparacao->rendimentoUnidade);

        if (! $rendimentoBase->isPositive()) {
            throw CalculoInvalido::rendimentoInvalido($preparacao->nome);
        }

        // Fração do lote usada: qtd_bruta ÷ rendimento
        $fracaoLote = $multiplicador
            ->multipliedBy(ConversorUnidade::paraBase($componente->quantidade, $componente->unidade, $preparacao->rendimentoUnidade->base())->multipliedBy($fator))
            ->dividedBy($rendimentoBase);

        foreach ($preparacao->componentes as $sub) {
            $this->somar($consumo, $sub, $fracaoLote, [...$pilha, $componente->itemId]);
        }
    }
}
