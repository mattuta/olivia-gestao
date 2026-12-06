<?php

namespace App\Filament\Widgets;

use App\Domain\Estoque\LoteValidade;
use App\Filament\Pages\Validades;
use App\Models\CompraItem;
use App\Services\ValidadeService;
use Filament\Widgets\Widget;

/**
 * Compras vencidas ou perto de vencer. Só aparece quando há o que avisar (sem validade lançada, o Início fica como sempre).
 */
class ValidadesWidget extends Widget
{
    protected string $view = 'filament.widgets.validades';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    /** @var ?list<array{lote: LoteValidade, item: CompraItem}> */
    private ?array $avisos = null;

    public static function canView(): bool
    {
        return app(ValidadeService::class)->avisos() !== [];
    }

    protected function getViewData(): array
    {
        return [
            'avisos' => $this->avisos ??= app(ValidadeService::class)->avisos(),
            'url' => Validades::getUrl(),
        ];
    }
}
