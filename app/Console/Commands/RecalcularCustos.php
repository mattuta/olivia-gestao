<?php

namespace App\Console\Commands;

use App\Services\CustoInsumoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('custos:recalcular')]
#[Description('Recalcula conteúdo das embalagens e custo vigente de todos os insumos')]
class RecalcularCustos extends Command
{
    public function handle(CustoInsumoService $servico): int
    {
        $total = $servico->recalcularTudo();

        $this->info("Custos recalculados: {$total} insumo(s).");

        return self::SUCCESS;
    }
}
