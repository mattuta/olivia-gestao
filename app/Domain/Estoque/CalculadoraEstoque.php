<?php

namespace App\Domain\Estoque;

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculoInvalido;
use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

/**
 * Saldo e custo médio de um insumo a partir dos eventos (seção 3 e 9 de docs/02-dominio-e-calculos.md).
 * Entre inventários, o saldo esperado cai com a baixa teórica das vendas; a contagem seguinte mostra o desvio.
 */
final class CalculadoraEstoque
{
    /**
     * Processa os eventos em ordem (data; no mesmo dia, contagem por último; depois $ordem).
     * Média ponderada: compra com saldo positivo → (saldo × custo médio + valor) ÷ (saldo + quantidade);
     * com saldo ≤ 0 (ou sem custo ainda), o custo médio passa a ser o da compra.
     * O peso da média é o saldo físico (sem a baixa teórica): a baixa depende das fichas, e o custo das fichas
     * depende deste custo — assim o custo médio não muda quando uma ficha é editada.
     *
     * @param  iterable<EventoEstoque>  $eventos
     * @param  ?string  $ateData  ignora eventos depois desta data (Y-m-d), inclusive
     */
    public static function processar(iterable $eventos, ?string $ateData = null): PosicaoEstoque
    {
        $lista = [];

        foreach ($eventos as $evento) {
            if ($ateData === null || $evento->data <= $ateData) {
                $lista[] = $evento;
            }
        }

        usort($lista, fn (EventoEstoque $a, EventoEstoque $b) => [$a->data, $a->tipo->ordemNoDia(), $a->ordem]
            <=> [$b->data, $b->tipo->ordemNoDia(), $b->ordem]);

        $saldo = $fisico = BigDecimal::zero();
        $custoMedio = null;
        $ultimaContagem = null;
        $extrato = [];

        foreach ($lista as $evento) {
            $quantidade = BigDecimal::of($evento->quantidade);

            if ($quantidade->isNegative()) {
                throw CalculoInvalido::quantidadeInvalida();
            }

            $anterior = $saldo;

            switch ($evento->tipo) {
                case TipoEvento::Compra:
                    if (! $quantidade->isPositive()) {
                        throw CalculoInvalido::quantidadeInvalida();
                    }

                    $valor = BigDecimal::of($evento->valor ?? '0');
                    $custoMedio = $fisico->isPositive() && $custoMedio !== null
                        ? $fisico->multipliedBy($custoMedio)->plus($valor)
                            ->dividedBy($fisico->plus($quantidade), CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp)
                        : $valor->dividedBy($quantidade, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);
                    $saldo = $saldo->plus($quantidade);
                    $fisico = $fisico->plus($quantidade);
                    break;

                case TipoEvento::Entrada:
                    $saldo = $saldo->plus($quantidade);
                    $fisico = $fisico->plus($quantidade);
                    break;

                case TipoEvento::Saida:
                    $saldo = $saldo->minus($quantidade);
                    $fisico = $fisico->minus($quantidade);
                    break;

                case TipoEvento::Baixa:
                    $saldo = $saldo->minus($quantidade);
                    break;

                case TipoEvento::Contagem:
                    $saldo = $fisico = $quantidade;
                    $ultimaContagem = $evento->data;
                    break;
            }

            $extrato[] = new LinhaExtrato($evento, $saldo->minus($anterior), $saldo, $custoMedio);
        }

        return new PosicaoEstoque($saldo, $custoMedio, $ultimaContagem, $extrato);
    }

    /** Contagem por embalagem: quantidade × conteúdo base (sem embalagem, a quantidade já está na unidade base). */
    public static function quantidadeBase(BigNumber|int|string $quantidade, BigNumber|int|string|null $conteudoBase): BigDecimal
    {
        $quantidade = BigDecimal::of($quantidade);

        if ($quantidade->isNegative()) {
            throw CalculoInvalido::quantidadeInvalida();
        }

        if ($conteudoBase === null) {
            return $quantidade;
        }

        if (! BigDecimal::of($conteudoBase)->isPositive()) {
            throw CalculoInvalido::embalagemSemConteudo();
        }

        return $quantidade->multipliedBy($conteudoBase);
    }

    /** Valor do estoque: só saldo positivo tem valor; sem custo, R$ 0. */
    public static function valor(BigNumber|int|string $saldo, BigNumber|int|string|null $custoUnitario): BigDecimal
    {
        $saldo = BigDecimal::of($saldo);

        if (! $saldo->isPositive() || $custoUnitario === null) {
            return BigDecimal::zero();
        }

        return $saldo->multipliedBy($custoUnitario)->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);
    }
}
