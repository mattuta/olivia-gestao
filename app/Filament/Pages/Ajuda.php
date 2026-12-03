<?php

namespace App\Filament\Pages;

use App\Support\Manual;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * Manual de uso (docs/manual/*.md). O colaborador vê só o manual da equipe.
 */
class Ajuda extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $title = 'Ajuda';

    protected static ?string $slug = 'ajuda';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.pages.ajuda';

    #[Url]
    public ?string $capitulo = null;

    public static function getNavigationGroup(): ?string
    {
        return auth()->user()?->ehDono() ? 'Sistema' : 'Dia a dia';
    }

    public function mount(): void
    {
        if ($this->capitulo !== null && ! Manual::podeLer(auth()->user(), $this->capitulo)) {
            abort(404);
        }
    }

    public function getTitle(): string
    {
        return $this->capitulo ? Manual::CAPITULOS[$this->capitulo] : 'Ajuda';
    }

    /** URL de um capítulo, com a seção opcional ("capitulo#secao"). */
    public static function urlDe(string $destino): string
    {
        [$capitulo, $secao] = array_pad(explode('#', $destino, 2), 2, null);

        // a Ajuda é da Gestão, inclusive no "Como usar" das telas do PDV
        return static::getUrl(['capitulo' => $capitulo], panel: 'admin').($secao ? '#'.$secao : '');
    }

    protected function getViewData(): array
    {
        $usuario = auth()->user();

        return [
            'capitulos' => Manual::capitulos($usuario),
            'secoes' => $this->capitulo ? Manual::secoes($this->capitulo) : [],
            'html' => $this->capitulo ? Manual::html($this->capitulo) : null,
            'dono' => $usuario?->ehDono() ?? false,
        ];
    }
}
