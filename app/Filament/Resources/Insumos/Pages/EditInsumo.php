<?php

namespace App\Filament\Resources\Insumos\Pages;

use App\Filament\Resources\Insumos\InsumoResource;
use App\Filament\Resources\Insumos\Widgets\HistoricoCustoChart;
use App\Filament\Resources\Insumos\Widgets\HistoricoCustoTabela;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInsumo extends EditRecord
{
    protected static string $resource = InsumoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Insumo com compra ou usado em ficha fica no histórico: desative em vez de excluir
            DeleteAction::make()
                ->hidden(fn () => $this->record->compraItens()->exists() || $this->record->usadoEmFicha()),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            HistoricoCustoChart::class,
            HistoricoCustoTabela::class,
        ];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
