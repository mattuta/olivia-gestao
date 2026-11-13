<?php

namespace App\Filament\Resources\ContasFixas\Widgets;

use App\Domain\Indices\AgendaContas;
use App\Filament\Resources\ContasFixas\PagarContaAction;
use App\Services\ContasPagarService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

/**
 * Painel das contas fixas: totais do mês, vencidas e o que vence (ou perde o desconto) nos próximos 7 dias.
 */
class ResumoContasWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.resumo-contas';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function pagarAction(): Action
    {
        return PagarContaAction::make()->size('sm');
    }

    #[On('contas-atualizadas')]
    public function atualizar(): void {}

    protected function getViewData(): array
    {
        $servico = app(ContasPagarService::class);
        $mes = $servico->doMes(today()->format('Y-m'));

        return [
            'totais' => AgendaContas::totais($mes),
            'vencidas' => $servico->vencidas(),
            'proximos' => $servico->proximos(),
            'mes' => $mes,
        ];
    }
}
