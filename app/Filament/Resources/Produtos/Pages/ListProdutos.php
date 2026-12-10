<?php

namespace App\Filament\Resources\Produtos\Pages;

use App\Filament\Pages\CardapioLoja;
use App\Filament\Resources\Produtos\ProdutoResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListProdutos extends ListRecords
{
    protected static string $resource = ProdutoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cardapioLoja')
                ->label('Cardápio da loja')
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('gray')
                ->url(CardapioLoja::getUrl()),
            CreateAction::make(),
        ];
    }
}
