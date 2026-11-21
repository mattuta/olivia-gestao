<?php

namespace App\Filament\Resources\Compras\Pages;

use App\Filament\Resources\Compras\CompraResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCompras extends ListRecords
{
    protected static string $resource = CompraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importarCupom')
                ->label('Importar cupom (QR code)')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(CompraResource::getUrl('importar')),
            CreateAction::make(),
        ];
    }
}
