<?php

namespace App\Services;

use App\Domain\Custos\CalculadoraCmvGeral;
use App\Domain\Custos\ItemMix;
use App\Domain\Custos\LeitorVendasCsv;
use App\Domain\Custos\ResultadoCmvGeral;
use App\Domain\Custos\ResultadoProduto;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Models\VendaPeriodo;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * CMV geral (mix de vendas do período), CMV do cardápio, importação de vendas e simulador.
 */
class CmvGeralService
{
    public function __construct(private CustoFichaService $fichas) {}

    /**
     * CMV teórico do período com custo e preço vigentes hoje.
     *
     * @param  array<int, string>  $custos  custo unitário por produto_id para substituir o vigente (simulador)
     */
    public function doPeriodo(PeriodoVenda $periodo, array $custos = []): ResultadoCmvGeral
    {
        $itens = $periodo->vendas()->with('produto')->get()
            ->map(fn (VendaPeriodo $venda) => new ItemMix(
                produtoId: $venda->produto_id,
                nome: $venda->produto->nome,
                custoUnitario: $custos[$venda->produto_id] ?? $venda->produto->custo_unitario,
                precoVenda: $venda->produto->preco_venda,
                quantidade: $venda->quantidade,
            ));

        return CalculadoraCmvGeral::doMix($itens, $this->fichas->taxasVenda());
    }

    /** Média simples dos CMV % dos produtos ativos (não ponderada). */
    public function mediaCardapio(): ?BigDecimal
    {
        return CalculadoraCmvGeral::mediaCardapio(
            Produto::query()->where('ativo', true)->pluck('cmv_percentual')->all(),
        );
    }

    /**
     * Importa "produto;quantidade". A quantidade importada substitui a do produto no período;
     * linhas repetidas do mesmo produto são somadas.
     *
     * @return array{importados: int, erros: list<string>}
     */
    public function importarCsv(PeriodoVenda $periodo, string $conteudo, bool $apagarAtuais = false): array
    {
        $leitura = LeitorVendasCsv::ler($conteudo);
        $produtos = Produto::all()->keyBy(fn (Produto $produto) => mb_strtolower(trim($produto->nome)));
        $erros = $leitura->erros;
        $quantidades = [];

        foreach ($leitura->linhas as $linha) {
            $produto = $produtos->get(mb_strtolower($linha->produto));

            if ($produto === null) {
                $erros[] = "Linha {$linha->numeroLinha}: produto \"{$linha->produto}\" não encontrado.";

                continue;
            }

            $quantidades[$produto->id] = BigDecimal::of($quantidades[$produto->id] ?? '0')->plus($linha->quantidade);
        }

        DB::transaction(function () use ($periodo, $quantidades, $apagarAtuais) {
            if ($apagarAtuais) {
                $periodo->vendas()->delete();
            }

            foreach ($quantidades as $produtoId => $quantidade) {
                $periodo->vendas()->updateOrCreate(['produto_id' => $produtoId], ['quantidade' => (string) $quantidade]);
            }
        });

        return ['importados' => count($quantidades), 'erros' => $erros];
    }

    /**
     * "E se o insumo variar X%?" — impacto em cada produto e, com período, no CMV geral.
     *
     * @return array{produtos: array<int, array{produto: Produto, atual: ResultadoProduto, simulado: ResultadoProduto}>, cmvAtual: ?ResultadoCmvGeral, cmvSimulado: ?ResultadoCmvGeral}
     */
    public function simular(int $insumoId, string $variacao, ?PeriodoVenda $periodo = null): array
    {
        $produtos = $this->fichas->simularVariacaoInsumo($insumoId, $variacao);

        $custosSimulados = array_map(fn (array $linha) => (string) $linha['simulado']->custoUnitario, $produtos);

        return [
            'produtos' => $produtos,
            'cmvAtual' => $periodo ? $this->doPeriodo($periodo) : null,
            'cmvSimulado' => $periodo ? $this->doPeriodo($periodo, $custosSimulados) : null,
        ];
    }
}
