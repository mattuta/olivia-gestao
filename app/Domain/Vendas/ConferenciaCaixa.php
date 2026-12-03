<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

/**
 * Dinheiro esperado na gaveta e diferença para o contado (seção 15.4).
 * Os pagamentos em dinheiro entram pelo valor da venda (já sem o troco).
 */
final class ConferenciaCaixa
{
    /**
     * @param  list<string>  $pagamentosDinheiro
     * @param  list<string>  $suprimentos
     * @param  list<string>  $sangrias
     */
    public static function calcular(
        string $fundoTroco,
        array $pagamentosDinheiro,
        array $suprimentos,
        array $sangrias,
        ?string $contado = null,
    ): ResultadoConferencia {
        $soma = function (array $valores): BigDecimal {
            $total = BigDecimal::zero()->toScale(2);

            foreach ($valores as $valor) {
                if (BigDecimal::of($valor)->isNegative()) {
                    throw VendaInvalida::valorCaixaNegativo();
                }

                $total = $total->plus($valor);
            }

            return $total;
        };

        $fundo = $soma([$fundoTroco]);
        $recebido = $soma($pagamentosDinheiro);
        $entradas = $soma($suprimentos);
        $saidas = $soma($sangrias);
        $esperado = $fundo->plus($recebido)->plus($entradas)->minus($saidas);
        $contagem = $contado === null ? null : $soma([$contado]);

        return new ResultadoConferencia(
            fundoTroco: $fundo,
            recebidoDinheiro: $recebido,
            suprimentos: $entradas,
            sangrias: $saidas,
            esperado: $esperado,
            contado: $contagem,
            diferenca: $contagem?->minus($esperado),
        );
    }
}
