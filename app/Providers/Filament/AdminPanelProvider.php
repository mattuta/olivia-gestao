<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EditarPerfil;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return IdentidadeOlivia::aplicar($panel, 'Gestão')
            ->default()
            ->id('admin')
            ->path('admin')
            ->profile(EditarPerfil::class, isSimple: false)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups(['Dia a dia', 'Metas', 'CMV geral', 'Estoque', 'Financeiro', 'Equipe', 'Sistema']);
    }
}
