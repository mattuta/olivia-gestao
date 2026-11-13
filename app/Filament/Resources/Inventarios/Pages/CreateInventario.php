<?php

namespace App\Filament\Resources\Inventarios\Pages;

use App\Filament\Resources\Inventarios\InventarioResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInventario extends CreateRecord
{
    protected static string $resource = InventarioResource::class;

    protected static ?string $title = 'Novo inventário';

    protected function getRedirectUrl(): string
    {
        return InventarioResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
