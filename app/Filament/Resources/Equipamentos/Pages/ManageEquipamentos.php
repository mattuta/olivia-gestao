<?php

namespace App\Filament\Resources\Equipamentos\Pages;

use App\Filament\Resources\Equipamentos\EquipamentoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEquipamentos extends ManageRecords
{
    protected static string $resource = EquipamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
