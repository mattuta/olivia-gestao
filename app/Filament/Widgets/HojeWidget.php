<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ProducaoDoDia;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Services\AcompanhamentoService;
use App\Services\CardapioService;
use Filament\Widgets\Widget;

/**
 * "Quanto preciso vender hoje?": meta do dia, quanto falta, clientes estimados e o botão do fechamento.
 */
class HojeWidget extends Widget
{
    protected string $view = 'filament.widgets.hoje';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function getViewData(): array
    {
        $hoje = app(AcompanhamentoService::class)->hoje();

        return [
            'hoje' => $hoje,
            'producao' => array_filter(app(CardapioService::class)->sugestaoProducao($hoje['data']), fn (array $linha) => $linha['sugestao']->quantidade !== null),
            'urlProducao' => ProducaoDoDia::getUrl(),
            'urlFechamento' => $hoje['fechamento']
                ? FechamentoDiarioResource::getUrl('edit', ['record' => $hoje['fechamento']])
                : FechamentoDiarioResource::getUrl('create', ['data' => $hoje['data']->toDateString()]),
        ];
    }
}
