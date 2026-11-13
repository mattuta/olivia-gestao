<?php

namespace App\Filament\Resources\ContasFixas\Pages;

use App\Filament\Resources\ContasFixas\ContaFixaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContasFixas extends ManageRecords
{
    protected static string $resource = ContaFixaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
