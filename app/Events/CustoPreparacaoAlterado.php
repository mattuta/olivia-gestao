<?php

namespace App\Events;

use App\Models\Preparacao;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Disparado quando o custo de uma preparação muda (os produtos são recalculados logo depois, em recalcularFichas).
 */
class CustoPreparacaoAlterado
{
    use Dispatchable;

    public function __construct(public Preparacao $preparacao) {}
}
