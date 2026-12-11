<?php

namespace App\Domain\Equipe;

/** Lançamento avulso no pagamento do mês. */
enum TipoLancamento: string
{
    /** Soma: bônus, ajuda de transporte, dia extra. */
    case Extra = 'extra';

    /** Desconta: adiantamento, vale, consumo. */
    case Desconto = 'desconto';

    public function rotulo(): string
    {
        return match ($this) {
            self::Extra => 'Extra (+)',
            self::Desconto => 'Desconto (−)',
        };
    }
}
