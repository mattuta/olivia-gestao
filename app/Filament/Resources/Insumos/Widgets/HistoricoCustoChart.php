<?php

namespace App\Filament\Resources\Insumos\Widgets;

use App\Models\Insumo;
use App\Services\HistoricoCustoService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Model;

/**
 * Custo de cada compra do insumo (e o custo médio, na política de média ponderada).
 */
class HistoricoCustoChart extends ChartWidget
{
    /** @var Insumo|null */
    public ?Model $record = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public function getHeading(): ?string
    {
        [, $rotulo] = HistoricoCustoService::unidadeExibicao($this->record->unidade_base);

        return "Custo por compra (R$/{$rotulo})";
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        [$fator] = HistoricoCustoService::unidadeExibicao($this->record->unidade_base);
        $historico = app(HistoricoCustoService::class)->historico($this->record);
        $valor = fn (?BigDecimal $custo) => $custo === null ? null : (string) $custo->multipliedBy($fator)->toScale(4, RoundingMode::HalfUp);

        $datasets = [[
            'label' => 'Custo da compra',
            'data' => array_map(fn (array $linha) => $valor($linha['ponto']->custoUnitario), $historico),
            'borderColor' => '#b45309',
            'backgroundColor' => '#b45309',
            'tension' => 0,
        ]];

        if ($historico !== [] && $historico[0]['media'] !== null) {
            $datasets[] = [
                'label' => 'Custo médio (estoque)',
                'data' => array_map(fn (array $linha) => $valor($linha['media']), $historico),
                'borderColor' => '#6b7280',
                'borderDash' => [6, 4],
                'pointRadius' => 0,
            ];
        }

        return [
            'labels' => array_map(fn (array $linha) => date('d/m/y', strtotime($linha['ponto']->data)), $historico),
            'datasets' => $datasets,
        ];
    }
}
