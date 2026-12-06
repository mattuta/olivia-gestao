<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AlertasWidget;
use App\Filament\Widgets\HojeWidget;
use App\Filament\Widgets\MesWidget;
use App\Filament\Widgets\PrimeirosPassosWidget;
use App\Filament\Widgets\RealizadoMetaChart;
use App\Filament\Widgets\ValidadesWidget;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Tela inicial depois do login: o dia de hoje, o mês até agora e o que precisa de atenção.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Início';

    protected static ?string $navigationLabel = 'Início';

    public function getWidgets(): array
    {
        return [
            PrimeirosPassosWidget::class,
            ValidadesWidget::class,
            HojeWidget::class,
            MesWidget::class,
            RealizadoMetaChart::class,
            AlertasWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 3];
    }
}
