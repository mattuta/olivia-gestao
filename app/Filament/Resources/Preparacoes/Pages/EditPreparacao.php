<?php

namespace App\Filament\Resources\Preparacoes\Pages;

use App\Filament\Resources\Preparacoes\PreparacaoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPreparacao extends EditRecord
{
    protected static string $resource = PreparacaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Usada em outra ficha: só desativar
            DeleteAction::make()
                ->hidden(fn () => $this->record->emUso()),
        ];
    }
}
