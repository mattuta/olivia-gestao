<?php

namespace App\Filament\Resources\CalendarioExcecoes\Pages;

use App\Filament\Resources\CalendarioExcecoes\CalendarioExcecaoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCalendarioExcecoes extends ManageRecords
{
    protected static string $resource = CalendarioExcecaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
