<?php

namespace App\Filament\Resources\Compras\Pages;

use App\Filament\Resources\Compras\CompraResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCompra extends CreateRecord
{
    use AvisaAltaDeCusto;

    protected static string $resource = CompraResource::class;

    protected function afterCreate(): void
    {
        $this->avisarAltas();
    }
}
