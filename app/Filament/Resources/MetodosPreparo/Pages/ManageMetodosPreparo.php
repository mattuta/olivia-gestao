<?php

namespace App\Filament\Resources\MetodosPreparo\Pages;

use App\Filament\Pages\LivretoCafes;
use App\Filament\Resources\MetodosPreparo\MetodoPreparoResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageMetodosPreparo extends ManageRecords
{
    protected static string $resource = MetodoPreparoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('livreto')
                ->label('Livreto de cafés')
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('gray')
                ->url(LivretoCafes::getUrl()),
            CreateAction::make()
                ->label('Novo método')
                ->slideOver(),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Cada método ativo vira uma página do livreto: como é feito, características e história.';
    }
}
