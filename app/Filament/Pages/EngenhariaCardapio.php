<?php

namespace App\Filament\Pages;

use App\Domain\Cardapio\ClassificacaoCardapio;
use App\Filament\Support\SoDono;
use App\Models\PeriodoVenda;
use App\Services\CardapioService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Curva ABC por margem e matriz de engenharia de cardápio (popularidade × margem) de um período de venda.
 */
class EngenhariaCardapio extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'CMV geral';

    protected static ?string $navigationLabel = 'Engenharia de cardápio';

    protected static ?string $title = 'Engenharia de cardápio';

    protected static ?string $slug = 'engenharia-cardapio';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.engenharia-cardapio';

    #[Url]
    public ?string $periodo = null;

    public function mount(): void
    {
        $this->periodo ??= (string) PeriodoVenda::query()->orderByDesc('data_inicio')->orderByDesc('id')->value('id');
    }

    protected function getViewData(): array
    {
        $periodo = $this->periodo ? PeriodoVenda::find($this->periodo) : null;
        $servico = app(CardapioService::class);
        $matriz = $periodo ? $servico->matriz($periodo) : null;

        return [
            'periodos' => PeriodoVenda::query()->orderByDesc('data_inicio')->pluck('nome', 'id'),
            'abc' => $periodo ? $servico->abc($periodo) : [],
            'matriz' => $matriz,
            'quadrantes' => collect(ClassificacaoCardapio::cases())->mapWithKeys(fn (ClassificacaoCardapio $c) => [
                $c->value => [
                    'classificacao' => $c,
                    'itens' => collect($matriz?->itens ?? [])->filter(fn ($item) => $item->classificacao === $c)->values(),
                ],
            ]),
        ];
    }
}
