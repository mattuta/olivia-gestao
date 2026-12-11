<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Ajuda;
use App\Models\Configuracao;
use App\Support\Manual;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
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

/**
 * O que os painéis da Olívia (Gestão e PDV) têm em comum: marca, cores, tema, login, "Como usar" e o seletor de módulo.
 */
final class IdentidadeOlivia
{
    /** Módulos que aparecem no seletor ao lado da logo: id do painel => rótulo. */
    public const MODULOS = ['admin' => 'Gestão', 'pdv' => 'PDV'];

    public static function aplicar(Panel $panel, string $nome): Panel
    {
        return $panel
            ->login(Login::class)
            ->brandName("Olívia — {$nome}")
            // Identidade visual: docs/ID VISUAL OLIVIA CAFÉ PDF.pdf; estilo neo brutalista em public/css/olivia/tema.css (ou Bauhaus/Clean, bauhaus.css/clean.css por cima)
            ->brandLogo(fn (): View => view('filament.partials.marca', ['modulo' => $nome, 'comSeletor' => self::comSeletor()]))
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
            // tema.css sempre; o tema escolhido (Gestão → Sistema → Aparência) vem por cima dele
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): HtmlString => self::estilos())
            // Gestão | PDV ao lado da logo (só com o PDV ligado; desligado, a marca fica como sempre foi)
            ->renderHook(PanelsRenderHook::TOPBAR_LOGO_AFTER, fn (): ?View => self::seletor())
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_AFTER, fn (): ?View => self::seletor())
            // "Como usar": link para a parte do manual de cada tela
            ->renderHook(PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE, fn (array $scopes): ?View => self::comoUsar($scopes), scopes: array_keys(Manual::TELAS))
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

    private static function estilos(): HtmlString
    {
        // folha do tema por cima de tema.css (o padrão não tem)
        $folha = match (Configuracao::tema()) {
            Configuracao::TEMA_BAUHAUS => 'bauhaus.css',
            Configuracao::TEMA_CLEAN => 'clean.css',
            default => null,
        };
        $arquivos = $folha ? ['tema.css', $folha] : ['tema.css'];

        $html = collect($arquivos)
            ->map(fn (string $arquivo) => '<link rel="stylesheet" href="'.asset("css/olivia/{$arquivo}").'?v='.filemtime(public_path("css/olivia/{$arquivo}")).'">')
            ->join('');

        // gráficos (Chart.js) com a fonte e a cor do texto do tema
        if ($folha) {
            $html .= "<script>(window.filamentChartJsGlobalPlugins ??= []).push({ id: 'olvFonte', install(grafico) { const raiz = getComputedStyle(document.documentElement); grafico.constructor.defaults.font.family = raiz.getPropertyValue('--olv-fonte').trim(); grafico.constructor.defaults.color = raiz.getPropertyValue('--olv-tinta').trim(); } });</script>";
        }

        return new HtmlString($html);
    }

    /** @param  list<string>  $scopes  classe da página (e do resource, nas páginas de resource) */
    private static function comoUsar(array $scopes): ?View
    {
        $destino = collect($scopes)->map(fn (string $tela) => Manual::destino($tela, auth()->user()))->filter()->first();

        return $destino ? view('filament.partials.como-usar', ['url' => Ajuda::urlDe($destino)]) : null;
    }

    private static function comSeletor(): bool
    {
        return auth()->check() && Configuracao::pdvAtivo();
    }

    private static function seletor(): ?View
    {
        return self::comSeletor() ? view('filament.partials.modulos', ['modulos' => self::MODULOS]) : null;
    }
}
