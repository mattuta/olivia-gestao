<?php

namespace App\Filament\Resources\Compras\Pages;

use App\Services\HistoricoCustoService;
use Filament\Notifications\Notification;

/**
 * Depois de salvar a compra: avisa os insumos que saíram mais caros que na compra anterior acima do limite.
 */
trait AvisaAltaDeCusto
{
    protected function avisarAltas(): void
    {
        foreach (app(HistoricoCustoService::class)->altasDaCompra($this->record) as $alta) {
            Notification::make()
                ->warning()
                ->title('Insumo mais caro')
                ->body(HistoricoCustoService::mensagem($alta))
                ->persistent()
                ->send();
        }
    }
}
