<?php

namespace App\Filament\Resources\PeriodosVenda\Pages;

use App\Filament\Resources\PeriodosVenda\PeriodoVendaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPeriodosVenda extends ListRecords
{
    protected static string $resource = PeriodoVendaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
