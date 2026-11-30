<?php

namespace App\Filament\Resources\Produtos\Pages;

use App\Filament\Resources\Produtos\ProdutoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduto extends EditRecord
{
    protected static string $resource = ProdutoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Com vendas lançadas ou em combo: só desativar
            DeleteAction::make()
                ->hidden(fn () => $this->record->temVendas() || $this->record->emCombos()),
        ];
    }
}
