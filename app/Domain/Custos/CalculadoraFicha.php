<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Custo de fichas: preparações (em lote) e produtos (fichas de venda).
 * custo_linha = quantidade × fator_unidade × fator_correcao × custo por unidade base do componente.
 */
final class CalculadoraFicha
{
    /** Escala interna de razões (CMV %, markup); exibição arredonda. */
    public const ESCALA_RAZAO = 10;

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

    /**
     * Ficha de venda: custo unitário, CMV %, preço sugerido, margem de contribuição e markup.
     * Taxas de venda (maquininha) não entram no CMV, só na margem.
     *
     * @param  array<int|string, DadosPreparacao>  $preparacoes
     * @param  array<int|string, DadosInsumoCusto>  $insumos
     */
    public static function calcularProduto(
        DadosProduto $produto,
        array $preparacoes,
        array $insumos,
        string $taxasVenda = '0',
    ): ResultadoProduto {
        $calculadora = new self($preparacoes, $insumos);

        $rendimento = BigDecimal::of($produto->rendimento);

        if (! $rendimento->isPositive()) {
            throw CalculoInvalido::rendimentoInvalido($produto->nome);
        }

        $linhas = array_map(fn (DadosComponente $componente) => $calculadora->linha($componente, []), $produto->componentes);

        $semCusto = $projetados = [];
        foreach ($linhas as $linha) {
            $semCusto = [...$semCusto, ...$calculadora->semCustoDaLinha($linha)];
            $projetados = [...$projetados, ...$calculadora->projetadosDaLinha($linha)];
        }

        $custoComponentes = BigDecimal::sum('0.000000', ...array_map(fn (LinhaFicha $linha) => $linha->custoLinha, $linhas));
        $custoAdicionais = BigDecimal::sum('0.0000', ...array_map(
            fn (DadosCustoAdicional $adicional) => $adicional->valor,
            array_filter($produto->custosAdicionais, fn (DadosCustoAdicional $adicional) => $adicional->entraNoCmv),
        ));

        $custoUnitario = $custoComponentes
            ->dividedBy($rendimento, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp)
            ->plus($custoAdicionais)
            ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);

        $preco = BigDecimal::of($produto->precoVenda);
        $alvo = BigDecimal::of($produto->cmvAlvo);
        $cmv = $preco->isPositive() ? $custoUnitario->dividedBy($preco, self::ESCALA_RAZAO, RoundingMode::HalfUp) : null;

        return new ResultadoProduto(
            linhas: $linhas,
            custoComponentes: $custoComponentes,
            custoAdicionais: $custoAdicionais,
            custoUnitario: $custoUnitario,
            precoVenda: $preco,
            cmvAlvo: $alvo,
            cmvPercentual: $cmv,
            precoSugerido: $alvo->isPositive()
                ? $custoUnitario->dividedBy($alvo, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp)
                : null,
            margemContribuicao: $preco->minus($custoUnitario)->minus($preco->multipliedBy($taxasVenda))
                ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
            markup: $custoUnitario->isPositive() ? $preco->dividedBy($custoUnitario, self::ESCALA_RAZAO, RoundingMode::HalfUp) : null,
            status: match (true) {
                $cmv === null => StatusCmv::SemPreco,
                $cmv->isLessThanOrEqualTo($alvo) => StatusCmv::Ok,
                default => StatusCmv::AcimaDoAlvo,
            },
            incompleto: $semCusto !== [],
            itensSemCusto: array_values(array_unique($semCusto)),
            itensProjetados: array_values(array_unique($projetados)),
        );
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

        $semCusto = $projetados = [];
        foreach ($linhas as $linha) {
            $semCusto = [...$semCusto, ...$this->semCustoDaLinha($linha)];
            $projetados = [...$projetados, ...$this->projetadosDaLinha($linha)];
        }

        return $this->calculadas[$id] = new ResultadoFicha(
            custoLote: BigDecimal::sum('0.000000', ...array_map(fn (LinhaFicha $linha) => $linha->custoLinha, $linhas)),
            rendimentoBase: $rendimentoBase,
            unidadeBase: $preparacao->rendimentoUnidade->base(),
            linhas: $linhas,
            incompleto: $semCusto !== [],
            itensSemCusto: array_values(array_unique($semCusto)),
            itensProjetados: array_values(array_unique($projetados)),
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
                projetado: $insumo->projetado,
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
            projetado: $sub->itensProjetados !== [],
        );
    }

    /** @return list<string> */
    private function projetadosDaLinha(LinhaFicha $linha): array
    {
        if (! $linha->projetado) {
            return [];
        }

        return $linha->componente->tipo === TipoItem::Insumo
            ? [$linha->nomeItem]
            : $this->calculadas[$linha->componente->itemId]->itensProjetados;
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
