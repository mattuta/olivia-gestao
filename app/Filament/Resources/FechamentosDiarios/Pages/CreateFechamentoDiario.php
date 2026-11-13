<?php

namespace App\Filament\Resources\FechamentosDiarios\Pages;

use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Models\FechamentoDiario;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Url;

class CreateFechamentoDiario extends CreateRecord
{
    protected static string $resource = FechamentoDiarioResource::class;

    protected static ?string $title = 'Lançar fechamento do dia';

    /** Data vinda do painel ("Lançar fechamento de hoje"). */
    #[Url(as: 'data')]
    public ?string $dia = null;

    public function mount(): void
    {
        // Dia já lançado: abre a edição em vez de duplicar
        if ($this->dia && $existente = FechamentoDiario::query()->whereDate('data', $this->dia)->first()) {
            $this->redirect(FechamentoDiarioResource::getUrl('edit', ['record' => $existente]));

            return;
        }

        parent::mount();

        if ($this->dia) {
            $this->form->fill([...$this->form->getRawState(), 'data' => $this->dia]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return FechamentoDiarioResource::getUrl('index');
    }
}
