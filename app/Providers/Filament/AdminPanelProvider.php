<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Ajuda;
use App\Filament\Pages\Dashboard;
use App\Support\Manual;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(isSimple: false)
            ->brandName('Olívia — Gestão')
            // Identidade visual: docs/ID VISUAL OLIVIA CAFÉ PDF.pdf; estilo neo brutalista em public/css/olivia/tema.css
            ->brandLogo(fn (): View => view('filament.partials.marca'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/marca/janela.svg'))
            ->font('Questrial')
            ->darkMode(false)
            ->colors([
                'primary' => Color::hex('#3c60a9'),
                'warning' => Color::hex('#f1c507'),
                'gray' => Color::Slate,
            ])
            // Instalável como aplicativo (Edge/Chrome: "Instalar este site como aplicativo")
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString('<link rel="manifest" href="'.asset('manifest.webmanifest').'"><meta name="theme-color" content="#3c60a9"><link rel="apple-touch-icon" href="'.asset('images/app/icone-192.png').'">'))
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="'.asset('css/olivia/tema.css').'?v='.filemtime(public_path('css/olivia/tema.css')).'">'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups(['Dia a dia', 'Metas', 'CMV geral', 'Estoque', 'Financeiro', 'Sistema'])
            // "Como usar": link para a parte do manual de cada tela
            ->renderHook(PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE, fn (array $scopes): ?View => $this->comoUsar($scopes), scopes: array_keys(Manual::TELAS))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /** @param  list<string>  $scopes  classe da página (e do resource, nas páginas de resource) */
    private function comoUsar(array $scopes): ?View
    {
        $destino = collect($scopes)->map(fn (string $tela) => Manual::destino($tela, auth()->user()))->filter()->first();

        return $destino ? view('filament.partials.como-usar', ['url' => Ajuda::urlDe($destino)]) : null;
    }
}
