<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Divisão da conta da mesa (seção 15.6): o que falta pagar e as partes iguais.
 * A conta fecha quando a soma dos pagamentos bate com o total, qualquer que seja a forma de dividir.
 */
final class DivisaoConta
{
    /**
     * @param  list<string>  $pagos  valores já pagos (sem o troco)
     */
    public static function restante(string $total, array $pagos): BigDecimal
    {
        return BigDecimal::of($total)->minus(BigDecimal::sum(BigDecimal::zero(), ...$pagos))->toScale(2);
    }

    /**
     * Valor dividido em partes iguais (2 casas); os centavos que sobram vão para a primeira parte.
     *
     * @return list<string>
     */
    public static function partesIguais(string $valor, int $pessoas): array
    {
        if ($pessoas < 1) {
            throw VendaInvalida::divisaoInvalida();
        }

        $total = BigDecimal::of($valor)->toScale(2);
        $base = $total->dividedBy($pessoas, 2, RoundingMode::Down);
        $primeira = $total->minus($base->multipliedBy($pessoas - 1));

        return [(string) $primeira, ...array_fill(0, $pessoas - 1, (string) $base)];
    }
}
