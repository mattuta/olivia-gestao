<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Ajuda;
use App\Filament\Pages\Dashboard;
use App\Support\Manual;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return IdentidadeOlivia::aplicar($panel, 'Gestão')
            ->default()
            ->id('admin')
            ->path('admin')
            ->profile(isSimple: false)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups(['Dia a dia', 'Metas', 'CMV geral', 'Estoque', 'Financeiro', 'Sistema'])
            // "Como usar": link para a parte do manual de cada tela
            ->renderHook(PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE, fn (array $scopes): ?View => $this->comoUsar($scopes), scopes: array_keys(Manual::TELAS));
    }

    /** @param  list<string>  $scopes  classe da página (e do resource, nas páginas de resource) */
    private function comoUsar(array $scopes): ?View
    {
        $destino = collect($scopes)->map(fn (string $tela) => Manual::destino($tela, auth()->user()))->filter()->first();

        return $destino ? view('filament.partials.como-usar', ['url' => Ajuda::urlDe($destino)]) : null;
    }
}
