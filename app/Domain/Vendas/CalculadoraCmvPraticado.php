<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * CMV praticado (seção 15.7): o custo das vendas pagas do PDV sobre o que foi de fato cobrado,
 * comparado com o mesmo custo sobre o preço de tabela. A diferença é o peso dos descontos e cortesias.
 * Usa as cópias gravadas em cada venda (preço, valor e custo da hora), não os cadastros de hoje.
 */
final class CalculadoraCmvPraticado
{
    private const ESCALA_CUSTO = 6;

    private const ESCALA_RAZAO = 10;

    /**
     * @param  list<DadosItemPraticado>  $itens
     */
    public static function calcular(array $itens): ResultadoCmvPraticado
    {
        $grupos = [];
        $semCusto = [];

        foreach ($itens as $item) {
            $bruto = BigDecimal::of($item->precoUnitario)->multipliedBy($item->quantidade)->toScale(2, RoundingMode::HalfUp);
            $valor = BigDecimal::of($item->valor)->toScale(2);
            $cortesia = $valor->isZero();

            if ($item->custoUnitario === null) {
                $semCusto[$item->chave] = $item->nome;
            }

            $grupos[$item->chave] ??= ['nome' => $item->nome, 'itens' => []];
            $grupos[$item->chave]['itens'][] = [
                'quantidade' => BigDecimal::of($item->quantidade),
                'bruto' => $bruto,
                'descontos' => $cortesia ? BigDecimal::zero()->toScale(2) : $bruto->minus($valor),
                'cortesias' => $cortesia ? $bruto : BigDecimal::zero()->toScale(2),
                'faturamento' => $valor,
                'custo' => BigDecimal::of($item->custoUnitario ?? '0')->multipliedBy($item->quantidade)->toScale(self::ESCALA_CUSTO, RoundingMode::HalfUp),
            ];
        }

        $linhas = array_map(fn (array $grupo) => self::linha($grupo['nome'], $grupo['itens']), array_values($grupos));
        usort($linhas, fn (LinhaCmvPraticado $a, LinhaCmvPraticado $b) => $b->faturamento->compareTo($a->faturamento) ?: strcmp($a->nome, $b->nome));

        $todos = array_merge(...array_map(fn (array $grupo) => $grupo['itens'], array_values($grupos)) ?: [[]]);

        return new ResultadoCmvPraticado(
            total: self::linha('Total', $todos),
            linhas: $linhas,
            semCusto: array_values($semCusto),
        );
    }

    /** @param  list<array<string, BigDecimal>>  $itens */
    private static function linha(string $nome, array $itens): LinhaCmvPraticado
    {
        $soma = fn (string $campo, int $escala) => BigDecimal::sum(BigDecimal::zero()->toScale($escala), ...array_column($itens, $campo));

        $bruto = $soma('bruto', 2);
        $faturamento = $soma('faturamento', 2);
        $custo = $soma('custo', self::ESCALA_CUSTO);

        return new LinhaCmvPraticado(
            nome: $nome,
            quantidade: $soma('quantidade', 3),
            bruto: $bruto,
            descontos: $soma('descontos', 2),
            cortesias: $soma('cortesias', 2),
            faturamento: $faturamento,
            custo: $custo,
            cmvTabela: $bruto->isPositive() ? $custo->dividedBy($bruto, self::ESCALA_RAZAO, RoundingMode::HalfUp) : null,
            cmvPraticado: $faturamento->isPositive() ? $custo->dividedBy($faturamento, self::ESCALA_RAZAO, RoundingMode::HalfUp) : null,
        );
    }
}
