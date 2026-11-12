<?php

namespace App\Events;

use App\Models\Insumo;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Disparado quando o custo vigente de um insumo muda.
 * Ponto de entrada da cascata insumo → preparações → produtos (fases 2 e 3).
 */
class CustoInsumoAlterado
{
    use Dispatchable;

    public function __construct(public Insumo $insumo) {}
}
