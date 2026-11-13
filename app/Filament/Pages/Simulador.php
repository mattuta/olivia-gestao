<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Models\Insumo;
use App\Models\PeriodoVenda;
use App\Services\CmvGeralService;
use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * "E se o insumo X variar Y%?" — impacto em cada ficha e no CMV geral, sem gravar nada.
 */
class Simulador extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'CMV geral';

    protected static ?string $navigationLabel = 'Simulador';

    protected static ?string $title = 'Simulador de variação de insumo';

    protected static ?string $slug = 'simulador';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.simulador';

    #[Url]
    public ?string $insumo = null;

    /** Variação em % (10 = +10%, -5 = −5%). */
    #[Url]
    public ?string $variacao = '10';

    #[Url]
    public ?string $periodo = null;

    public bool $somenteAfetados = true;

    protected function getViewData(): array
    {
        $dados = [
            'insumos' => Insumo::query()->whereNotNull('custo_unitario_atual')->orderBy('nome')->pluck('nome', 'id'),
            'periodos' => PeriodoVenda::query()->orderByDesc('data_inicio')->pluck('nome', 'id'),
            'simulacao' => null,
            'erro' => null,
        ];

        if (! $this->insumo || ! is_numeric($this->variacao)) {
            return $dados;
        }

        try {
            $simulacao = app(CmvGeralService::class)->simular(
                (int) $this->insumo,
                (string) BigDecimal::of($this->variacao)->dividedBy(100, 6, RoundingMode::HalfUp),
                $this->periodo ? PeriodoVenda::find($this->periodo) : null,
            );
        } catch (InvalidArgumentException $erro) {
            return [...$dados, 'erro' => $erro->getMessage()];
        }

        if ($this->somenteAfetados) {
            $simulacao['produtos'] = array_filter(
                $simulacao['produtos'],
                fn (array $linha) => ! $linha['atual']->custoUnitario->isEqualTo($linha['simulado']->custoUnitario),
            );
        }

        return [...$dados, 'simulacao' => $simulacao];
    }
}
