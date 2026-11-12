<?php

namespace App\Listeners;

use App\Events\CustoInsumoAlterado;
use App\Services\CustoFichaService;

/**
 * Cascata: insumo mudou de custo → preparações (inclusive sub-receitas) → produtos.
 */
class RecalcularFichas
{
    public function __construct(private CustoFichaService $servico) {}

    public function handle(CustoInsumoAlterado $evento): void
    {
        $this->servico->recalcularFichas();
    }
}
