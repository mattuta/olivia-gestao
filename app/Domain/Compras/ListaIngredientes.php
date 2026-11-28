<?php

namespace App\Domain\Compras;

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Estoque\ExplosorFicha;
use Brick\Math\Exception\MathException;
use InvalidArgumentException;

/**
 * Insumos usados pelas fichas de venda (direto ou dentro de preparações, em cascata) e os produtos que usam cada um.
 * Base da lista de compras: a explosão é a mesma da baixa pelas vendas (seção 10 de docs/02-dominio-e-calculos.md),
 * então a próxima versão (com quantidades) parte dos coeficientes que ela já calcula.
 */
final readonly class ListaIngredientes
{
    /**
     * @param  array<int|string, list<string>>  $usos  insumo_id → nomes dos produtos que o usam, em ordem alfabética
     * @param  list<string>  $erros  fichas que não puderam ser explodidas ("Produto: motivo")
     */
    private function __construct(
        public array $usos,
        public array $erros,
    ) {}

    /**
     * @param  list<DadosProduto>  $produtos  fichas que entram na lista (o chamador escolhe: ex. só as ativas)
     * @param  array<int|string, DadosPreparacao>  $preparacoes  indexadas por id
     * @param  array<int|string, DadosInsumoCusto>  $insumos  indexados por id
     */
    public static function dasFichas(array $produtos, array $preparacoes, array $insumos): self
    {
        $usos = $erros = [];

        foreach ($produtos as $produto) {
            try {
                $consumo = ExplosorFicha::porUnidade($produto, $preparacoes, $insumos);
            } catch (CalculoInvalido $erro) {
                $erros[] = "{$produto->nome}: {$erro->getMessage()}";

                continue;
            } catch (MathException|InvalidArgumentException) {
                $erros[] = "{$produto->nome}: ficha inválida";

                continue;
            }

            foreach (array_keys($consumo) as $insumoId) {
                $usos[$insumoId][] = $produto->nome;
            }
        }

        foreach ($usos as &$nomes) {
            $nomes = array_values(array_unique($nomes));
            sort($nomes, SORT_STRING | SORT_FLAG_CASE);
        }

        return new self($usos, $erros);
    }
}
