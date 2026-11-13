<?php

namespace App\Filament\Resources\ContasFixas\Pages;

use App\Filament\Resources\ContasFixas\ContaFixaResource;
use App\Filament\Resources\ContasFixas\Widgets\ContasPorCategoriaChart;
use App\Filament\Resources\ContasFixas\Widgets\ContasPrevistoPagoChart;
use App\Filament\Resources\ContasFixas\Widgets\ResumoContasWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Livewire\Attributes\On;

/**
 * Painel das contas fixas (mês, vencidas, próximos dias, gráficos) em cima da lista.
 */
class ManageContasFixas extends ManageRecords
{
    protected static string $resource = ContaFixaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ResumoContasWidget::class,
            ContasPorCategoriaChart::class,
            ContasPrevistoPagoChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }

    /** Pagamento feito no painel: a coluna "Este mês" da tabela também muda. */
    #[On('contas-atualizadas')]
    public function atualizar(): void {}
}
