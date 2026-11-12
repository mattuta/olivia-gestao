<?php

namespace App\Filament\Resources\Preparacoes\Pages;

use App\Filament\Resources\Preparacoes\PreparacaoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPreparacoes extends ListRecords
{
    protected static string $resource = PreparacaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
