<?php

namespace App\Filament\Pages;

use App\Models\Configuracao;
use App\Services\RelatorioPdvService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Relatório do PDV (só o dono, só com o PDV ligado): CMV praticado × a preço de tabela e vendas por hora.
 * Fica na Gestão por ser análise com custo; o menu do PDV continua só com o que é do balcão.
 */
class RelatorioPdv extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'CMV geral';

    protected static ?string $navigationLabel = 'Relatório do PDV';

    protected static ?string $title = 'Relatório do PDV';

    protected static ?string $slug = 'relatorio-pdv';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.pages.relatorio-pdv';

    #[Url]
    public ?string $inicio = null;

    #[Url]
    public ?string $fim = null;

    public static function canAccess(): bool
    {
        return (auth()->user()?->ehDono() ?? false) && Configuracao::pdvAtivo();
    }

    public function mount(): void
    {
        $this->inicio ??= today()->startOfMonth()->toDateString();
        $this->fim ??= today()->toDateString();
    }

    protected function getViewData(): array
    {
        $data = fn (?string $valor, CarbonImmutable $padrao) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $valor) ? CarbonImmutable::parse($valor) : $padrao;
        $inicio = $data($this->inicio, CarbonImmutable::today()->startOfMonth());
        $fim = $data($this->fim, CarbonImmutable::today());

        if ($fim->lessThan($inicio)) {
            [$inicio, $fim] = [$fim, $inicio];
        }

        $relatorio = app(RelatorioPdvService::class);
        $porHora = $relatorio->vendasPorHora($inicio->toDateString(), $fim->toDateString());

        // barras: todas as horas entre a primeira e a última com venda (hora sem venda = sem barra)
        $porChave = collect($porHora['linhas'])->keyBy('hora');
        $barras = $porChave->isEmpty() ? [] : collect(range($porChave->keys()->min(), $porChave->keys()->max()))
            ->map(fn (int $hora) => ['hora' => $hora, 'linha' => $porChave->get($hora)])
            ->all();

        return [
            'periodoInicio' => $inicio,
            'periodoFim' => $fim,
            'cmv' => $relatorio->cmvPraticado($inicio->toDateString(), $fim->toDateString()),
            'porHora' => $porHora,
            'barras' => $barras,
            'maiorMedia' => collect($porHora['linhas'])->max(fn ($linha) => (float) (string) $linha['mediaPorDia']) ?: 0,
        ];
    }
}
