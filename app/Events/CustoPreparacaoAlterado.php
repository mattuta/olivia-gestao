<?php

namespace App\Events;

use App\Models\Preparacao;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Disparado quando o custo de uma preparação muda. Gancho para recalcular produtos (fase 3).
 */
class CustoPreparacaoAlterado
{
    use Dispatchable;

    public function __construct(public Preparacao $preparacao) {}
}
