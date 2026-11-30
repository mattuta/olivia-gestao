<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Custo, CMV, preço sugerido e margem de um combo, a partir do custo e do preço vigentes de cada produto.
 * Mesmas fórmulas do produto (seção 6); o preço avulso é o dos produtos vendidos separados.
 */
final class CalculadoraCombo
{
    public static function calcular(DadosCombo $combo, string $taxasVenda = '0'): ResultadoCombo
    {
        $escala = CalculadoraCustoInsumo::ESCALA_CUSTO;
        $razao = CalculadoraFicha::ESCALA_RAZAO;

        $linhas = array_map(function (DadosItemCombo $item) use ($escala) {
            if (! BigDecimal::of($item->quantidade)->isPositive()) {
                throw new CalculoInvalido("Quantidade de \"{$item->nome}\" no combo deve ser maior que zero.");
            }

            return new LinhaCombo(
                item: $item,
                custo: BigDecimal::of($item->custoUnitario)->multipliedBy($item->quantidade)->toScale($escala, RoundingMode::HalfUp),
                precoAvulso: BigDecimal::of($item->precoVenda)->multipliedBy($item->quantidade)->toScale($escala, RoundingMode::HalfUp),
            );
        }, $combo->itens);

        $custo = BigDecimal::sum(BigDecimal::zero()->toScale($escala), ...array_map(fn (LinhaCombo $linha) => $linha->custo, $linhas));
        $avulso = BigDecimal::sum(BigDecimal::zero()->toScale($escala), ...array_map(fn (LinhaCombo $linha) => $linha->precoAvulso, $linhas));
        $preco = BigDecimal::of($combo->precoVenda);
        $alvo = BigDecimal::of($combo->cmvAlvo);

        $cmv = $preco->isPositive() ? $custo->dividedBy($preco, $razao, RoundingMode::HalfUp) : null;
        $sugerido = $alvo->isPositive() ? $custo->dividedBy($alvo, $escala, RoundingMode::HalfUp) : null;
        $margem = fn (BigDecimal $valor) => $valor->minus($custo)->minus($valor->multipliedBy($taxasVenda))->toScale($escala, RoundingMode::HalfUp);
        $semCusto = array_map(fn (DadosItemCombo $item) => $item->nome, array_filter($combo->itens, fn (DadosItemCombo $item) => $item->incompleto));

        return new ResultadoCombo(
            linhas: $linhas,
            custo: $custo,
            precoAvulso: $avulso,
            precoVenda: $preco,
            desconto: $avulso->isPositive() ? BigDecimal::one()->minus($preco->dividedBy($avulso, $razao, RoundingMode::HalfUp)) : null,
            cmvAlvo: $alvo,
            cmvPercentual: $cmv,
            status: match (true) {
                $cmv === null => StatusCmv::SemPreco,
                $cmv->isLessThanOrEqualTo($alvo) => StatusCmv::Ok,
                default => StatusCmv::AcimaDoAlvo,
            },
            precoSugerido: $sugerido,
            descontoMaximo: $avulso->isPositive() && $sugerido !== null
                ? BigDecimal::one()->minus($sugerido->dividedBy($avulso, $razao, RoundingMode::HalfUp))
                : null,
            margemContribuicao: $margem($preco),
            margemAvulsa: $margem($avulso),
            markup: $custo->isPositive() ? $preco->dividedBy($custo, $razao, RoundingMode::HalfUp) : null,
            incompleto: $semCusto !== [],
            itensSemCusto: array_values(array_unique($semCusto)),
        );
    }
}
