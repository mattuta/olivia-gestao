<?php

namespace App\Filament\Resources\FechamentosDiarios\Pages;

use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFechamentosDiarios extends ListRecords
{
    protected static string $resource = FechamentoDiarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Lançar fechamento'),
        ];
    }
}
