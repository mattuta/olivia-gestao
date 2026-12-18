<?php

namespace App\Services;

use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\LinhaFicha;
use App\Domain\Custos\ResultadoFicha;
use App\Domain\Custos\ResultadoProduto;
use App\Domain\Custos\SimuladorVariacao;
use App\Domain\Custos\Unidade;
use App\Events\CustoPreparacaoAlterado;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Ponte entre os models de ficha e a CalculadoraFicha: monta os dados, calcula e grava os caches.
 */
class CustoFichaService
{
    /** Cascata completa: preparações (sub-receitas em ordem) e depois produtos. */
    public function recalcularFichas(): void
    {
        $this->recalcularPreparacoes();
        $this->recalcularProdutos();
    }

    /** Recalcula custo unitário, CMV % e status (caches) de todos os produtos. */
    public function recalcularProdutos(): void
    {
        [$preparacoes, $insumos] = $this->dados();
        $taxas = $this->taxasVenda();

        foreach (Produto::with(['componentes', 'custosAdicionais'])->get() as $produto) {
            try {
                $resultado = CalculadoraFicha::calcularProduto($produto->paraDados(), $preparacoes, $insumos, $taxas);
            } catch (CalculoInvalido|InvalidArgumentException $erro) {
                Log::warning("Produto {$produto->id} não calculado: {$erro->getMessage()}");

                continue;
            }

            $produto->custo_unitario = (string) $resultado->custoUnitario;
            $produto->cmv_percentual = $resultado->cmvPercentual === null
                ? null
                : (string) $resultado->cmvPercentual->toScale(4, RoundingMode::HalfUp);
            $produto->status_cmv = $resultado->status;
            $produto->custo_incompleto = $resultado->incompleto;

            if ($produto->isDirty()) {
                $produto->saveQuietly();
            }
        }
    }

    /** Resultado completo de um produto gravado (quadro de resultado, ficha impressa). */
    public function calcularProduto(Produto $produto): ResultadoProduto|string
    {
        return $this->simularProduto($produto->load(['componentes', 'custosAdicionais'])->paraDados());
    }

    /**
     * Calcula um produto a partir do estado do formulário, sem gravar.
     *
     * @return ResultadoProduto|string resultado, ou a mensagem de erro
     */
    public function simularProduto(DadosProduto $produto): ResultadoProduto|string
    {
        [$preparacoes, $insumos] = $this->dados();

        try {
            return CalculadoraFicha::calcularProduto($produto, $preparacoes, $insumos, $this->taxasVenda());
        } catch (CalculoInvalido $erro) {
            return $erro->getMessage();
        } catch (MathException|InvalidArgumentException) {
            return 'Componente ou número inválido.';
        }
    }

    /**
     * Simulador: recalcula os produtos ativos com o custo de um insumo variado, sem gravar.
     *
     * @param  string  $variacao  fração: 0.10 = +10%
     * @return array<int, array{produto: Produto, atual: ResultadoProduto, simulado: ResultadoProduto}>
     */
    public function simularVariacaoInsumo(int $insumoId, string $variacao): array
    {
        [$preparacoes, $insumos] = $this->dados();

        return $this->comparar($preparacoes, $insumos, SimuladorVariacao::aplicar($insumos, $insumoId, $variacao));
    }

    /**
     * Recalcula os produtos ativos com outro custo para um insumo (ex.: o de antes de uma compra), sem gravar.
     *
     * @return array<int, array{produto: Produto, atual: ResultadoProduto, simulado: ResultadoProduto}>
     */
    public function simularCustoInsumo(int $insumoId, ?string $custo): array
    {
        [$preparacoes, $insumos] = $this->dados();

        return $this->comparar($preparacoes, $insumos, SimuladorVariacao::substituir($insumos, $insumoId, $custo));
    }

    /**
     * @param  array<int, DadosPreparacao>  $preparacoes
     * @param  array<int, DadosInsumoCusto>  $insumos
     * @param  array<int, DadosInsumoCusto>  $simulados
     * @return array<int, array{produto: Produto, atual: ResultadoProduto, simulado: ResultadoProduto}>
     */
    private function comparar(array $preparacoes, array $insumos, array $simulados): array
    {
        $taxas = $this->taxasVenda();
        $resultado = [];

        foreach (Produto::with(['componentes', 'custosAdicionais'])->where('ativo', true)->orderBy('nome')->get() as $produto) {
            try {
                $resultado[$produto->id] = [
                    'produto' => $produto,
                    'atual' => CalculadoraFicha::calcularProduto($produto->paraDados(), $preparacoes, $insumos, $taxas),
                    'simulado' => CalculadoraFicha::calcularProduto($produto->paraDados(), $preparacoes, $simulados, $taxas),
                ];
            } catch (CalculoInvalido) {
                continue;
            }
        }

        return $resultado;
    }

    public function taxasVenda(): string
    {
        return Configuracao::valor(Configuracao::TAXAS_VENDA_PERCENTUAL) ?? '0';
    }

    /**
     * Recalcula todas as preparações (a calculadora resolve a ordem das sub-receitas).
     * Volume pequeno (uma cafeteria): mais simples e seguro que seguir só o grafo afetado.
     */
    public function recalcularPreparacoes(): void
    {
        [$preparacoes, $insumos] = $this->dados();

        foreach (Preparacao::all() as $preparacao) {
            try {
                $resultado = CalculadoraFicha::calcularPreparacao($preparacao->id, $preparacoes, $insumos);
            } catch (CalculoInvalido $erro) {
                Log::warning("Preparação {$preparacao->id} não calculada: {$erro->getMessage()}");

                continue;
            }

            $preparacao->custo_lote = (string) $resultado->custoLote;
            $preparacao->custo_unitario_base = (string) $resultado->custoUnitarioBase();
            $preparacao->custo_incompleto = $resultado->incompleto;

            if ($preparacao->isDirty()) {
                $preparacao->saveQuietly();
                CustoPreparacaoAlterado::dispatch($preparacao);
            }
        }
    }

    /**
     * Calcula uma preparação ainda não salva (estado do formulário), substituindo a versão gravada.
     *
     * @return ResultadoFicha|string resultado, ou a mensagem de erro (ciclo, unidade incompatível…)
     */
    public function simular(DadosPreparacao $candidata): ResultadoFicha|string
    {
        [$preparacoes, $insumos] = $this->dados();
        $preparacoes[$candidata->id] = $candidata;

        try {
            return CalculadoraFicha::calcularPreparacao($candidata->id, $preparacoes, $insumos);
        } catch (CalculoInvalido $erro) {
            return $erro->getMessage();
        } catch (MathException|InvalidArgumentException) {
            return 'Componente ou número inválido.';
        }
    }

    /** Custo de uma linha isolada, para exibir ao lado do componente no formulário. */
    public function simularLinha(DadosComponente $componente): LinhaFicha|string
    {
        $resultado = $this->simular(new DadosPreparacao('linha', 'Linha', '1', Unidade::Un, [$componente]));

        return is_string($resultado) ? $resultado : $resultado->linhas[0];
    }

    /** Unidade base de um item de ficha ("insumo:3" ou "preparacao:5"). */
    public function unidadeBaseDoItem(string $chave): ?Unidade
    {
        [$tipo, $id] = array_pad(explode(':', $chave, 2), 2, null);

        return match ($tipo) {
            'insumo' => Insumo::find($id)?->unidade_base,
            'preparacao' => Preparacao::find($id)?->rendimento_unidade?->base(),
            default => null,
        };
    }

    /**
     * Preparações e insumos no formato do domínio (também usados para explodir as fichas na baixa do estoque).
     *
     * @return array{0: array<int, DadosPreparacao>, 1: array<int, DadosInsumoCusto>}
     */
    public function dados(): array
    {
        $preparacoes = Preparacao::with('componentes')->get()
            ->mapWithKeys(fn (Preparacao $preparacao) => [$preparacao->id => $preparacao->paraDados()])
            ->all();

        // withExists: o custo projetado só vale sem compra
        $insumos = Insumo::withExists('compraItens')->get()
            ->mapWithKeys(fn (Insumo $insumo) => [$insumo->id => $insumo->paraDadosCusto()])
            ->all();

        return [$preparacoes, $insumos];
    }
}
