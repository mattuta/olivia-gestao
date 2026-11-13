<?php

namespace App\Filament\Widgets;

use App\Domain\Indices\LinhaDia;
use App\Services\AcompanhamentoService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Widgets\ChartWidget;

/**
 * Faturamento acumulado do mês × meta acumulada, dia a dia.
 */
class RealizadoMetaChart extends ChartWidget
{
    protected ?string $heading = 'Realizado × meta (acumulado do mês)';

    protected static ?int $sort = 3;

    /** Totais do mês: só o dono. */
    public static function canView(): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }

    protected int|string|array $columnSpan = ['default' => 1, 'lg' => 2];

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $linhas = app(AcompanhamentoService::class)->hoje()['mes']['acompanhamento']->linhas;

        // Meta acumulada do mês inteiro (inclusive dias futuros)
        $meta = BigDecimal::zero();
        $metas = array_map(function (LinhaDia $linha) use (&$meta) {
            $meta = $meta->plus($linha->meta ?? 0);

            return self::reais($meta);
        }, $linhas);

        return [
            'labels' => array_map(fn (LinhaDia $linha) => $linha->data->format('d'), $linhas),
            'datasets' => [
                [
                    'label' => 'Meta',
                    'data' => $metas,
                    'borderColor' => '#9ca3af',
                    'borderDash' => [6, 4],
                    'pointRadius' => 0,
                ],
                [
                    'label' => 'Realizado',
                    'data' => array_map(fn (LinhaDia $linha) => $linha->passado ? self::reais($linha->realizadoAcumulado) : null, $linhas),
                    'borderColor' => '#16a34a',
                    'backgroundColor' => 'rgba(22, 163, 74, .15)',
                    'fill' => true,
                ],
            ],
        ];
    }

    /** Valor para o gráfico (o Chart.js só desenha número). */
    private static function reais(BigDecimal $valor): string
    {
        return (string) $valor->toScale(2, RoundingMode::HalfUp);
    }
}
