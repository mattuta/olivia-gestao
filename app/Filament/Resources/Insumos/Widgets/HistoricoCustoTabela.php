<?php

namespace App\Filament\Resources\Insumos\Widgets;

use App\Models\Insumo;
use App\Services\HistoricoCustoService;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

/**
 * Compras do insumo, da mais recente para a mais antiga, com a variação sobre a compra anterior.
 */
class HistoricoCustoTabela extends Widget
{
    /** @var Insumo|null */
    public ?Model $record = null;

    protected string $view = 'filament.widgets.historico-custo';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $servico = app(HistoricoCustoService::class);

        return [
            'historico' => array_reverse($servico->historico($this->record)),
            'unidade' => HistoricoCustoService::unidadeExibicao($this->record->unidade_base),
            'limite' => $servico->limite(),
        ];
    }
}
