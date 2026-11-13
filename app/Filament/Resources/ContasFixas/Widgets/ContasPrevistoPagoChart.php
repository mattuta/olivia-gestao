<?php

namespace App\Filament\Resources\ContasFixas\Widgets;

use App\Services\ContasPagarService;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

/**
 * Previsto × pago das contas fixas nos últimos 12 meses.
 */
class ContasPrevistoPagoChart extends ChartWidget
{
    protected ?string $heading = 'Previsto × pago (12 meses)';

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    #[On('contas-atualizadas')]
    public function atualizar(): void {}

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $historico = app(ContasPagarService::class)->historico();

        return [
            'labels' => array_map(fn (array $linha) => date('m/y', strtotime($linha['competencia'].'-01')), $historico),
            'datasets' => [
                ['label' => 'Previsto', 'data' => array_map(fn (array $linha) => (string) $linha['previsto'], $historico), 'backgroundColor' => '#d1d5db'],
                ['label' => 'Pago', 'data' => array_map(fn (array $linha) => (string) $linha['pago'], $historico), 'backgroundColor' => '#16a34a'],
            ],
        ];
    }
}
