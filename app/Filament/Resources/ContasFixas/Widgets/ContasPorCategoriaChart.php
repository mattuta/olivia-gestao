<?php

namespace App\Filament\Resources\ContasFixas\Widgets;

use App\Domain\Indices\AgendaContas;
use App\Services\ContasPagarService;
use Brick\Math\BigDecimal;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

/**
 * Contas do mês por categoria.
 */
class ContasPorCategoriaChart extends ChartWidget
{
    protected ?string $heading = 'Contas do mês por categoria';

    protected static ?int $sort = 2;

    protected ?string $maxHeight = '260px';

    private const CORES = ['#b45309', '#2563eb', '#16a34a', '#9333ea', '#dc2626', '#0891b2', '#ca8a04', '#6b7280', '#db2777'];

    #[On('contas-atualizadas')]
    public function atualizar(): void {}

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $categorias = AgendaContas::porCategoria(app(ContasPagarService::class)->doMes(today()->format('Y-m')));

        return [
            'labels' => array_keys($categorias),
            'datasets' => [[
                'data' => array_map(fn (BigDecimal $valor) => (string) $valor, array_values($categorias)),
                'backgroundColor' => array_slice(array_merge(self::CORES, self::CORES), 0, count($categorias)),
            ]],
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
