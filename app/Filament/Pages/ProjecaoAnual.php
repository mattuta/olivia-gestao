<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Services\IndicesService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Doze meses com fixos vigentes (pega mudanças de valor como o aluguel no mês 7), ponto de equilíbrio e meta.
 */
class ProjecaoAnual extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Metas';

    protected static ?string $navigationLabel = 'Projeção 12 meses';

    protected static ?string $title = 'Projeção 12 meses';

    protected static ?string $slug = 'projecao';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.projecao-anual';

    /** "2026-11"; vazio = a partir do mês da abertura. */
    #[Url]
    public ?string $inicio = null;

    protected function getViewData(): array
    {
        $inicio = preg_match('/^\d{4}-\d{2}$/', (string) $this->inicio)
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$this->inicio}-01")
            : null;

        $meses = app(IndicesService::class)->projecao($inicio?->year, $inicio?->month);

        return [
            'meses' => array_map(fn ($indices) => [
                'indices' => $indices,
                'nome' => PainelMes::nomeMes(CarbonImmutable::create($indices->ano, $indices->mes)),
                'chave' => sprintf('%04d-%02d', $indices->ano, $indices->mes),
            ], $meses),
        ];
    }
}
