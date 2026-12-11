<?php

namespace App\Providers\Filament;

use App\Filament\Pdv\Pages\VenderPdv;
use App\Livewire\TrocarOperador;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

/**
 * Módulo PDV (fase 19): painel à parte da Gestão, com menu no alto para sobrar a tela toda para a venda.
 * Desligado na configuração, as telas devolvem 403 e o seletor de módulo some.
 */
class PdvPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return IdentidadeOlivia::aplicar($panel, 'PDV')
            ->id('pdv')
            ->path('pdv')
            ->topNavigation()
            ->homeUrl(fn () => VenderPdv::getUrl(panel: 'pdv'))
            // Trocar operador com PIN (fase 21b), ao lado do menu do usuário
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => auth()->check() ? Blade::render('@livewire($componente)', ['componente' => TrocarOperador::class]) : '')
            ->discoverPages(in: app_path('Filament/Pdv/Pages'), for: 'App\Filament\Pdv\Pages');
    }
}
