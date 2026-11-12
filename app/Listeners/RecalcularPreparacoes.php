<?php

namespace App\Listeners;

use App\Events\CustoInsumoAlterado;
use App\Services\CustoFichaService;

/**
 * Cascata: insumo mudou de custo → preparações (inclusive as que usam outras preparações).
 */
class RecalcularPreparacoes
{
    public function __construct(private CustoFichaService $servico) {}

    public function handle(CustoInsumoAlterado $evento): void
    {
        $this->servico->recalcularPreparacoes();
    }
}
