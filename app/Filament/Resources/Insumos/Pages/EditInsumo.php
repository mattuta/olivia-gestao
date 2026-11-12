<?php

namespace App\Filament\Resources\Insumos\Pages;

use App\Filament\Resources\Insumos\InsumoResource;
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
}
