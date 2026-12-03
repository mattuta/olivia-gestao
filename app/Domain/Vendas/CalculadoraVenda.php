<?php

namespace App\Domain\Vendas;

use App\Domain\Compras\CalculadoraCupom;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Contas de uma venda do PDV (seção 15 de `02-dominio-e-calculos.md`): itens, desconto do item,
 * desconto da venda rateado pelos itens, total, pagamentos e troco. Valores em R$ com 2 casas.
 */
final class CalculadoraVenda
{
    /**
     * @param  list<DadosItemVenda>  $itens
     */
    public static function calcular(array $itens, string $descontoVenda = '0'): ResultadoVenda
    {
        if ($itens === []) {
            throw VendaInvalida::semItens();
        }

        $brutos = [];
        $liquidos = [];

        foreach ($itens as $item) {
            if (! BigDecimal::of($item->quantidade)->isPositive()) {
                throw VendaInvalida::quantidadeInvalida($item->nome);
            }

            if (BigDecimal::of($item->precoUnitario)->isNegative()) {
                throw VendaInvalida::precoNegativo($item->nome);
            }

            $bruto = BigDecimal::of($item->precoUnitario)->multipliedBy($item->quantidade)->toScale(2, RoundingMode::HalfUp);
            $desconto = BigDecimal::of($item->desconto);

            if ($desconto->isNegative() || $desconto->isGreaterThan($bruto)) {
                throw VendaInvalida::descontoItemInvalido($item->nome);
            }

            $brutos[] = $bruto;
            $liquidos[] = $bruto->minus($desconto)->toScale(2);
        }

        $subtotal = BigDecimal::sum(BigDecimal::zero()->toScale(2), ...$liquidos);
        $descontoDaVenda = BigDecimal::of($descontoVenda)->toScale(2, RoundingMode::HalfUp);

        if ($descontoDaVenda->isNegative() || $descontoDaVenda->isGreaterThan($subtotal)) {
            throw VendaInvalida::descontoVendaInvalido();
        }

        // mesmo rateio do desconto do cupom (seção 13): proporcional, sobra de centavos no maior
        $rateado = $descontoDaVenda->isZero()
            ? array_fill(0, count($liquidos), '0.00')
            : CalculadoraCupom::ratear(array_map('strval', $liquidos), (string) $descontoDaVenda);

        $linhas = [];

        foreach ($itens as $indice => $item) {
            $parte = BigDecimal::of($rateado[$indice]);

            $linhas[] = new LinhaVenda(
                item: $item,
                bruto: $brutos[$indice],
                liquido: $liquidos[$indice],
                descontoRateado: $parte,
                valor: $liquidos[$indice]->minus($parte),
            );
        }

        return new ResultadoVenda(
            linhas: $linhas,
            bruto: BigDecimal::sum(BigDecimal::zero()->toScale(2), ...$brutos),
            subtotal: $subtotal,
            descontoVenda: $descontoDaVenda,
            total: $subtotal->minus($descontoDaVenda),
        );
    }

    /** Desconto em % sobre um valor, convertido em R$ (2 casas, HALF_UP). Percentual como fração (0.10 = 10%). */
    public static function descontoPercentual(string $valor, string $percentual): string
    {
        return (string) BigDecimal::of($valor)->multipliedBy($percentual)->toScale(2, RoundingMode::HalfUp);
    }

    /** O desconto total (itens + venda, cortesia incluída) passa do limite, como fração do bruto? */
    public static function excedeLimiteDesconto(ResultadoVenda $venda, string $limite): bool
    {
        return $venda->descontoTotal()->isGreaterThan($venda->bruto->multipliedBy($limite));
    }

    /**
     * Confere os pagamentos com o total e devolve o troco. Venda com total 0 (só cortesia) não tem pagamento.
     *
     * @param  list<DadosPagamento>  $pagamentos
     */
    public static function troco(string $total, array $pagamentos): BigDecimal
    {
        $pago = BigDecimal::zero()->toScale(2);
        $troco = BigDecimal::zero()->toScale(2);

        foreach ($pagamentos as $pagamento) {
            $valor = BigDecimal::of($pagamento->valor);

            if (! $valor->isPositive()) {
                throw VendaInvalida::pagamentoInvalido();
            }

            if ($pagamento->valorRecebido !== null) {
                $recebido = BigDecimal::of($pagamento->valorRecebido);

                if ($recebido->isLessThan($valor)) {
                    throw VendaInvalida::recebidoMenorQueValor();
                }

                if (! $pagamento->dinheiro && $recebido->isGreaterThan($valor)) {
                    throw VendaInvalida::trocoForaDoDinheiro();
                }

                $troco = $troco->plus($recebido->minus($valor));
            }

            $pago = $pago->plus($valor);
        }

        if (! $pago->isEqualTo($total)) {
            throw VendaInvalida::pagamentoNaoBate(
                (string) BigDecimal::of($total)->toScale(2, RoundingMode::HalfUp),
                (string) $pago->toScale(2, RoundingMode::HalfUp),
            );
        }

        return $troco->toScale(2, RoundingMode::HalfUp);
    }
}
