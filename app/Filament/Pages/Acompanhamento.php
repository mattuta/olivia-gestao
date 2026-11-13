<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Services\AcompanhamentoService;
use App\Support\Formato;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Realizado × meta dia a dia, acumulado, projeção de fechamento, ticket médio e perda real do mês.
 */
class Acompanhamento extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Dia a dia';

    protected static ?string $navigationLabel = 'Acompanhamento do mês';

    protected static ?string $title = 'Acompanhamento do mês';

    protected static ?string $slug = 'acompanhamento';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.acompanhamento';

    /** "2026-11" */
    #[Url]
    public ?string $mes = null;

    public function mount(): void
    {
        $this->mes ??= now()->format('Y-m');
    }

    protected function getViewData(): array
    {
        $data = preg_match('/^\d{4}-\d{2}$/', (string) $this->mes)
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$this->mes}-01")
            : now()->toImmutable()->startOfMonth();

        return [
            ...app(AcompanhamentoService::class)->doMes($data->year, $data->month),
            'tituloMes' => Formato::mes($data),
        ];
    }
}
