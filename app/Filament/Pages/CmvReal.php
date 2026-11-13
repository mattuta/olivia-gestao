<?php

namespace App\Filament\Pages;

use App\Domain\Estoque\StatusInventario;
use App\Filament\Support\SoDono;
use App\Models\Inventario;
use App\Services\EstoqueService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use LogicException;
use UnitEnum;

/**
 * CMV real (inventário) × CMV teórico (mix dos fechamentos) entre dois inventários fechados.
 */
class CmvReal extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Estoque';

    protected static ?string $navigationLabel = 'CMV real × teórico';

    protected static ?string $title = 'CMV real × teórico';

    protected static ?string $slug = 'estoque/cmv-real';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.cmv-real';

    #[Url]
    public ?string $inicial = null;

    #[Url]
    public ?string $final = null;

    public function mount(): void
    {
        // Padrão: os dois inventários fechados mais recentes
        $ultimos = Inventario::query()->where('status', StatusInventario::Fechado)->orderByDesc('data')->limit(2)->pluck('id');

        $this->final ??= isset($ultimos[0]) ? (string) $ultimos[0] : null;
        $this->inicial ??= isset($ultimos[1]) ? (string) $ultimos[1] : null;
    }

    protected function getViewData(): array
    {
        $inicial = $this->inicial ? Inventario::find($this->inicial) : null;
        $final = $this->final ? Inventario::find($this->final) : null;
        $calculo = null;
        $erro = null;

        if ($inicial && $final) {
            try {
                $calculo = app(EstoqueService::class)->cmvReal($inicial, $final);
            } catch (LogicException $excecao) {
                $erro = $excecao->getMessage();
            }
        }

        return [
            'inventarios' => Inventario::query()->where('status', StatusInventario::Fechado)->orderByDesc('data')->get()
                ->mapWithKeys(fn (Inventario $inventario) => [$inventario->id => $inventario->data->format('d/m/Y')]),
            'inventarioInicial' => $inicial,
            'inventarioFinal' => $final,
            'resultado' => $calculo['resultado'] ?? null,
            'teorico' => $calculo['teorico'] ?? null,
            'fechamentos' => $calculo['fechamentos'] ?? 0,
            'fichasComErro' => $calculo['fichasComErro'] ?? [],
            'erro' => $erro,
        ];
    }
}
