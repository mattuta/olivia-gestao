<?php

namespace App\Filament\Resources\MeiosPagamento\Pages;

use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMeiosPagamento extends ManageRecords
{
    protected static string $resource = MeioPagamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
