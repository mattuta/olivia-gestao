<?php

namespace App\Filament\Resources\CafesEspeciais\Pages;

use App\Filament\Pages\LivretoCafes;
use App\Filament\Resources\CafesEspeciais\CafeEspecialResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCafesEspeciais extends ManageRecords
{
    protected static string $resource = CafeEspecialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('livreto')
                ->label('Livreto de cafés')
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('gray')
                ->url(LivretoCafes::getUrl()),
            CreateAction::make()
                ->label('Novo café')
                ->slideOver(),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Os cafés de cada mês e os métodos em que são servidos viram as "Experiências do mês" no livreto.';
    }
}
