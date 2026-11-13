<?php

namespace App\Filament\Resources\MovimentosEstoque\Pages;

use App\Filament\Resources\MovimentosEstoque\MovimentoEstoqueResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMovimentosEstoque extends ManageRecords
{
    protected static string $resource = MovimentoEstoqueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Lançar entrada ou saída'),
        ];
    }
}
