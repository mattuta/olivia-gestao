<?php

namespace App\Filament\Resources\FechamentosDiarios\Pages;

use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFechamentoDiario extends EditRecord
{
    protected static string $resource = FechamentoDiarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return FechamentoDiarioResource::getUrl('index');
    }
}
