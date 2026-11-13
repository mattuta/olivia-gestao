<?php

namespace App\Filament\Pages;

use App\Domain\Custos\LinhaMix;
use App\Domain\Custos\ResultadoCmvGeral;
use App\Filament\Support\SoDono;
use App\Models\PeriodoVenda;
use App\Services\CmvGeralService;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Painel de CMV: CMV geral teórico do período (mix), rankings e CMV médio do cardápio.
 */
class PainelCmv extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'CMV geral';

    protected static ?string $navigationLabel = 'Painel de CMV';

    protected static ?string $title = 'Painel de CMV';

    protected static ?string $slug = 'painel-cmv';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.painel-cmv';

    #[Url]
    public ?string $periodo = null;

    public function mount(): void
    {
        $this->periodo ??= (string) PeriodoVenda::query()->latest('data_inicio')->value('id') ?: null;
    }

    protected function getViewData(): array
    {
        $servico = app(CmvGeralService::class);
        $periodo = $this->periodo ? PeriodoVenda::find($this->periodo) : null;
        $resultado = $periodo ? $servico->doPeriodo($periodo) : null;

        return [
            'periodos' => PeriodoVenda::query()->orderByDesc('data_inicio')->pluck('nome', 'id'),
            'periodoAtual' => $periodo,
            'resultado' => $resultado,
            'mediaCardapio' => $servico->mediaCardapio(),
            // Piores CMV primeiro; produto sem preço (CMV null) no fim
            'rankingCmv' => $resultado ? $this->ranking($resultado, fn (LinhaMix $a, LinhaMix $b) => ($b->cmv ?? BigDecimal::of(-1))->compareTo($a->cmv ?? BigDecimal::of(-1))) : [],
            'rankingMargem' => $resultado ? $this->ranking($resultado, fn (LinhaMix $a, LinhaMix $b) => $b->margemTotal->compareTo($a->margemTotal)) : [],
        ];
    }

    /** @return list<LinhaMix> */
    private function ranking(ResultadoCmvGeral $resultado, callable $ordem): array
    {
        $linhas = $resultado->linhas;
        usort($linhas, $ordem);

        return $linhas;
    }
}
