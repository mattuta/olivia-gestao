<?php

namespace App\Filament\Resources\Maquininhas\Pages;

use App\Filament\Pages\CompararMaquininhas;
use App\Filament\Resources\Maquininhas\MaquininhaResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageMaquininhas extends ManageRecords
{
    protected static string $resource = MaquininhaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('comparar')
                ->label('Comparar')
                ->icon(Heroicon::OutlinedScale)
                ->color('gray')
                ->url(CompararMaquininhas::getUrl()),
            CreateAction::make(),
        ];
    }
}
