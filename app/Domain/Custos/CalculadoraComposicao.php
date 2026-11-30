<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Participação de cada componente no custo da ficha e, quando todos estão na mesma unidade base,
 * na quantidade total (ex.: 150 g de café = 10% da massa). Só para o resumo da ficha.
 */
final class CalculadoraComposicao
{
    public const ESCALA_FRACAO = 10;

    public static function daPreparacao(ResultadoFicha $resultado): Composicao
    {
        return self::calcular($resultado->linhas, '1', []);
    }

    /** @param  list<DadosCustoAdicional>  $custosAdicionais */
    public static function doProduto(ResultadoProduto $resultado, string $rendimento, array $custosAdicionais): Composicao
    {
        return self::calcular($resultado->linhas, $rendimento, $custosAdicionais);
    }

    /** Participação de cada produto (× quantidade) no custo do combo; sem composição na quantidade. */
    public static function doCombo(ResultadoCombo $resultado): Composicao
    {
        return new Composicao(
            fatias: array_map(fn (LinhaCombo $linha) => new FatiaComposicao(
                nome: $linha->item->nome,
                componente: null,
                qtdBase: null,
                custo: $linha->custo,
                incompleto: $linha->item->incompleto,
                fracaoCusto: $resultado->custo->isPositive()
                    ? $linha->custo->dividedBy($resultado->custo, self::ESCALA_FRACAO, RoundingMode::HalfUp)
                    : null,
                fracaoQuantidade: null,
            ), $resultado->linhas),
            custoTotal: $resultado->custo,
            unidadeComum: null,
            quantidadeTotal: null,
        );
    }

    /**
     * Custos por unidade da ficha: linha ÷ rendimento; custos adicionais que entram no CMV como estão.
     *
     * @param  list<LinhaFicha>  $linhas
     * @param  list<DadosCustoAdicional>  $custosAdicionais
     */
    public static function calcular(array $linhas, string $rendimento, array $custosAdicionais): Composicao
    {
        $rendimento = BigDecimal::of($rendimento);

        if (! $rendimento->isPositive()) {
            throw CalculoInvalido::rendimentoInvalido('ficha');
        }

        $partes = [];

        foreach ($linhas as $linha) {
            $partes[] = [
                'nome' => $linha->nomeItem,
                'componente' => $linha->componente,
                'qtd' => $linha->qtdBase,
                'custo' => $linha->custoLinha->dividedBy($rendimento, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
                'incompleto' => $linha->incompleto,
            ];
        }

        foreach ($custosAdicionais as $adicional) {
            if ($adicional->entraNoCmv) {
                $partes[] = [
                    'nome' => $adicional->descricao,
                    'componente' => null,
                    'qtd' => null,
                    'custo' => BigDecimal::of($adicional->valor),
                    'incompleto' => false,
                ];
            }
        }

        $unidades = array_unique(array_map(fn (LinhaFicha $linha) => $linha->componente->unidade->base()->value, $linhas));
        $unidadeComum = count($unidades) === 1 ? Unidade::from(reset($unidades)) : null;

        $custoTotal = BigDecimal::sum('0', ...array_column($partes, 'custo'));
        $quantidadeTotal = $unidadeComum === null
            ? null
            : BigDecimal::sum('0', ...array_map(fn (LinhaFicha $linha) => $linha->qtdBase, $linhas));

        $fracao = fn (BigDecimal $parte, ?BigDecimal $total) => $total !== null && $total->isPositive()
            ? $parte->dividedBy($total, self::ESCALA_FRACAO, RoundingMode::HalfUp)
            : null;

        return new Composicao(
            fatias: array_map(fn (array $parte) => new FatiaComposicao(
                nome: $parte['nome'],
                componente: $parte['componente'],
                qtdBase: $parte['qtd'],
                custo: $parte['custo'],
                incompleto: $parte['incompleto'],
                fracaoCusto: $fracao($parte['custo'], $custoTotal),
                fracaoQuantidade: $parte['qtd'] === null ? null : $fracao($parte['qtd'], $quantidadeTotal),
            ), $partes),
            custoTotal: $custoTotal,
            unidadeComum: $unidadeComum,
            quantidadeTotal: $quantidadeTotal,
        );
    }
}
