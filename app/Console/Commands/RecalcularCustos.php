<?php

namespace App\Console\Commands;

use App\Services\CustoFichaService;
use App\Services\CustoInsumoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('custos:recalcular')]
#[Description('Recalcula embalagens, custo vigente dos insumos e custo das preparações e produtos')]
class RecalcularCustos extends Command
{
    public function handle(CustoInsumoService $insumos, CustoFichaService $fichas): int
    {
        $total = $insumos->recalcularTudo();
        $fichas->recalcularFichas();

        $this->info("Custos recalculados: {$total} insumo(s) , preparações e produtos que dependem deles.");

        return self::SUCCESS;
    }
}
