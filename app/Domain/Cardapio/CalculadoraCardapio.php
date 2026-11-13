<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\LinhaMix;
use App\Domain\Indices\CalculadoraIndices;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Curva ABC por margem e matriz de engenharia de cardápio, a partir do mix de vendas (fase 4).
 */
final class CalculadoraCardapio
{
    public const LIMITE_A = '0.80';

    public const LIMITE_B = '0.95';

    /** Fração da participação média abaixo da qual o item é "pouco popular" (regra 70%). */
    public const FATOR_POPULARIDADE = '0.7';

    /**
     * Ordena pela margem total (decrescente) e classifica pela participação acumulada:
     * até 80% = A, até 95% = B, resto = C. O primeiro item é sempre A; margem ≤ 0 é sempre C.
     *
     * @param  iterable<LinhaMix>  $linhas
     * @return list<LinhaAbc>
     */
    public static function abc(iterable $linhas): array
    {
        $linhas = [...$linhas];
        usort($linhas, fn (LinhaMix $a, LinhaMix $b) => $b->margemTotal->compareTo($a->margemTotal));

        $positivas = array_filter($linhas, fn (LinhaMix $l) => $l->margemTotal->isPositive());
        $total = BigDecimal::sum('0', ...array_map(fn (LinhaMix $l) => $l->margemTotal, $positivas));
        $acumulada = BigDecimal::zero();
        $resultado = [];

        foreach ($linhas as $i => $linha) {
            $participacao = $linha->margemTotal->isPositive() && $total->isPositive()
                ? $linha->margemTotal->dividedBy($total, CalculadoraIndices::ESCALA, RoundingMode::HalfUp)
                : BigDecimal::zero();
            $acumulada = $acumulada->plus($participacao);

            $classe = match (true) {
                ! $linha->margemTotal->isPositive() => 'C',
                $i === 0, $acumulada->isLessThanOrEqualTo(self::LIMITE_A) => 'A',
                $acumulada->isLessThanOrEqualTo(self::LIMITE_B) => 'B',
                default => 'C',
            };

            $resultado[] = new LinhaAbc($linha->produtoId, $linha->nome, $linha->quantidade, $linha->margemTotal, $participacao, $acumulada, $classe);
        }

        return $resultado;
    }

    /**
     * Matriz de engenharia de cardápio (Kasavana & Smith):
     * popular = participação na quantidade ≥ 70% × (1 ÷ nº de itens);
     * lucrativo = margem unitária ≥ margem média ponderada (Σ margem total ÷ Σ quantidade).
     *
     * @param  iterable<LinhaMix>  $linhas
     */
    public static function matriz(iterable $linhas): ResultadoMatriz
    {
        $linhas = array_values(array_filter([...$linhas], fn (LinhaMix $l) => $l->quantidade->isPositive()));

        if ($linhas === []) {
            return new ResultadoMatriz([], null, null);
        }

        $quantidade = BigDecimal::sum(...array_map(fn (LinhaMix $l) => $l->quantidade, $linhas));
        $margem = BigDecimal::sum(...array_map(fn (LinhaMix $l) => $l->margemTotal, $linhas));
        $limite = BigDecimal::of(self::FATOR_POPULARIDADE)->dividedBy(count($linhas), CalculadoraIndices::ESCALA, RoundingMode::HalfUp);
        $margemMedia = $margem->dividedBy($quantidade, CalculadoraIndices::ESCALA, RoundingMode::HalfUp);

        $itens = array_map(function (LinhaMix $linha) use ($quantidade, $limite, $margemMedia) {
            $participacao = $linha->quantidade->dividedBy($quantidade, CalculadoraIndices::ESCALA, RoundingMode::HalfUp);
            $margemUnitaria = $linha->margemTotal->dividedBy($linha->quantidade, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);
            $popular = $participacao->isGreaterThanOrEqualTo($limite);
            $lucrativo = $margemUnitaria->isGreaterThanOrEqualTo($margemMedia);

            return new ItemMatriz(
                produtoId: $linha->produtoId,
                nome: $linha->nome,
                quantidade: $linha->quantidade,
                participacaoQuantidade: $participacao,
                margemUnitaria: $margemUnitaria,
                margemTotal: $linha->margemTotal,
                popular: $popular,
                lucrativo: $lucrativo,
                classificacao: ClassificacaoCardapio::de($popular, $lucrativo),
            );
        }, $linhas);

        return new ResultadoMatriz($itens, $limite, $margemMedia);
    }
}
