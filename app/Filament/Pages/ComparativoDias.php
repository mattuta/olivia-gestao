<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Services\CardapioService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Comparativo por dia da semana e custo fixo por dia aberto: vale abrir num dia fraco?
 */
class ComparativoDias extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Metas';

    protected static ?string $navigationLabel = 'Comparativo por dia';

    protected static ?string $title = 'Comparativo por dia da semana';

    protected static ?string $slug = 'comparativo-dias';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.comparativo-dias';

    #[Url]
    public string $semanas = '8';

    protected function getViewData(): array
    {
        $semanas = in_array((int) $this->semanas, [4, 8, 12, 26], true) ? (int) $this->semanas : 8;

        return app(CardapioService::class)->comparativoDias($semanas);
    }
}
