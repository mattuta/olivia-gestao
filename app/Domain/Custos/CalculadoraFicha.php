<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Custo de fichas (preparações em lote; produtos na fase 3).
 * custo_linha = quantidade × fator_unidade × fator_correcao × custo por unidade base do componente.
 */
final class CalculadoraFicha
{
    /** @var array<int|string, ResultadoFicha> */
    private array $calculadas = [];

    /**
     * @param  array<int|string, DadosPreparacao>  $preparacoes  indexadas por id
     * @param  array<int|string, DadosInsumoCusto>  $insumos  indexados por id
     */
    private function __construct(
        private readonly array $preparacoes,
        private readonly array $insumos,
    ) {}

    /**
     * @param  array<int|string, DadosPreparacao>  $preparacoes
     * @param  array<int|string, DadosInsumoCusto>  $insumos
     */
    public static function calcularPreparacao(int|string $id, array $preparacoes, array $insumos): ResultadoFicha
    {
        return (new self($preparacoes, $insumos))->preparacao($id, []);
    }

    /**
     * Calcula várias preparações reaproveitando as sub-receitas já calculadas.
     *
     * @param  array<int|string, DadosPreparacao>  $preparacoes
     * @param  array<int|string, DadosInsumoCusto>  $insumos
     * @return array<int|string, ResultadoFicha>
     */
    public static function calcularTodas(array $preparacoes, array $insumos): array
    {
        $calculadora = new self($preparacoes, $insumos);

        return array_map(fn (DadosPreparacao $preparacao) => $calculadora->preparacao($preparacao->id, []), $preparacoes);
    }

    /** @param  list<int|string>  $pilha  preparações em cálculo (para detectar ciclo) */
    private function preparacao(int|string $id, array $pilha): ResultadoFicha
    {
        $preparacao = $this->preparacoes[$id] ?? throw new InvalidArgumentException("Preparação {$id} não informada.");

        if (in_array($id, $pilha, true)) {
            throw CalculoInvalido::cicloSubReceitas($preparacao->nome);
        }

        if (isset($this->calculadas[$id])) {
            return $this->calculadas[$id];
        }

        $rendimentoBase = ConversorUnidade::paraBase($preparacao->rendimentoQtd, $preparacao->rendimentoUnidade);

        if (! $rendimentoBase->isPositive()) {
            throw CalculoInvalido::rendimentoInvalido($preparacao->nome);
        }

        $linhas = array_map(fn (DadosComponente $componente) => $this->linha($componente, [...$pilha, $id]), $preparacao->componentes);

        $semCusto = [];
        foreach ($linhas as $linha) {
            $semCusto = [...$semCusto, ...$this->semCustoDaLinha($linha)];
        }

        return $this->calculadas[$id] = new ResultadoFicha(
            custoLote: BigDecimal::sum('0.000000', ...array_map(fn (LinhaFicha $linha) => $linha->custoLinha, $linhas)),
            rendimentoBase: $rendimentoBase,
            unidadeBase: $preparacao->rendimentoUnidade->base(),
            linhas: $linhas,
            incompleto: $semCusto !== [],
            itensSemCusto: array_values(array_unique($semCusto)),
        );
    }

    /** @param  list<int|string>  $pilha */
    private function linha(DadosComponente $componente, array $pilha): LinhaFicha
    {
        if (! BigDecimal::of($componente->quantidade)->isPositive()) {
            throw CalculoInvalido::quantidadeComponenteInvalida();
        }

        $fator = BigDecimal::of($componente->fatorCorrecao);

        if ($fator->isLessThan(1)) {
            throw CalculoInvalido::fatorCorrecaoInvalido();
        }

        if ($componente->tipo === TipoItem::Insumo) {
            $insumo = $this->insumos[$componente->itemId] ?? throw new InvalidArgumentException("Insumo {$componente->itemId} não informado.");
            $qtdBase = ConversorUnidade::paraBase($componente->quantidade, $componente->unidade, $insumo->unidadeBase);
            $qtdBruta = $qtdBase->multipliedBy($fator);

            return new LinhaFicha(
                componente: $componente,
                nomeItem: $insumo->nome,
                qtdBase: $qtdBase,
                qtdBruta: $qtdBruta,
                custoLinha: $qtdBruta->multipliedBy($insumo->custoUnitarioBase ?? 0)
                    ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
                incompleto: $insumo->custoUnitarioBase === null,
            );
        }

        $sub = $this->preparacao($componente->itemId, $pilha);
        $qtdBase = ConversorUnidade::paraBase($componente->quantidade, $componente->unidade, $sub->unidadeBase);
        $qtdBruta = $qtdBase->multipliedBy($fator);

        return new LinhaFicha(
            componente: $componente,
            nomeItem: $this->preparacoes[$componente->itemId]->nome,
            qtdBase: $qtdBase,
            qtdBruta: $qtdBruta,
            custoLinha: $sub->custoDe($qtdBruta),
            incompleto: $sub->incompleto,
        );
    }

    /** @return list<string> */
    private function semCustoDaLinha(LinhaFicha $linha): array
    {
        if (! $linha->incompleto) {
            return [];
        }

        return $linha->componente->tipo === TipoItem::Insumo
            ? [$linha->nomeItem]
            : $this->calculadas[$linha->componente->itemId]->itensSemCusto;
    }
}
