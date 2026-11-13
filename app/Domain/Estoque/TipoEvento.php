<?php

namespace App\Domain\Estoque;

enum TipoEvento: string
{
    /** Item de compra: entra quantidade e valor (muda o custo médio). */
    case Compra = 'compra';

    /** Entrada avulsa (brinde, devolução): entra quantidade ao custo médio atual. */
    case Entrada = 'entrada';

    /** Saída avulsa (perda, consumo interno, doação). */
    case Saida = 'saida';

    /** Contagem de inventário fechado: o saldo passa a ser o contado. */
    case Contagem = 'contagem';

    public function rotulo(): string
    {
        return match ($this) {
            self::Compra => 'Compra',
            self::Entrada => 'Entrada avulsa',
            self::Saida => 'Saída avulsa',
            self::Contagem => 'Inventário',
        };
    }

    /** No mesmo dia, a contagem vem depois de tudo (o inventário é contado no fim do dia). */
    public function ordemNoDia(): int
    {
        return $this === self::Contagem ? 1 : 0;
    }
}
