<?php

namespace App\Filament\Pages;

use App\Domain\Indices\CalculadoraIndices;
use App\Domain\Indices\Calendario;
use App\Filament\Support\SoDono;
use App\Models\Configuracao;
use App\Services\EquipeService;
use App\Services\IndicesService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Ponto de equilíbrio, meta do mês e do dia, custos fixos e "e se eu faturar R$ X?".
 */
class PainelMes extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Metas';

    protected static ?string $navigationLabel = 'Painel do mês';

    protected static ?string $title = 'Painel do mês';

    protected static ?string $slug = 'painel-mes';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.painel-mes';

    /** "2026-11" */
    #[Url]
    public ?string $mes = null;

    /** Faturamento para simular lucro, margem de segurança e payback (vazio = a meta do mês). */
    #[Url]
    public ?string $faturamento = null;

    public function mount(): void
    {
        $this->mes ??= now()->format('Y-m');
    }

    protected function getViewData(): array
    {
        $servico = app(IndicesService::class);
        $data = $this->dataDoMes();
        $indices = $servico->doMes($data->year, $data->month);
        $r = $indices->resultado;

        $porDiaSemana = collect($indices->metasPorDia)
            ->groupBy(fn (array $dia) => (int) $dia['data']->format('w'))
            ->map(fn ($dias, $diaSemana) => [
                'nome' => Calendario::NOMES_DIAS[$diaSemana],
                'quantidade' => $dias->count(),
                'peso' => $dias->first()['peso'],
                'meta' => $dias->first()['meta'],
            ])
            ->sortBy(fn ($linha, $diaSemana) => ($diaSemana + 6) % 7)
            ->values();

        $usaMeta = ! is_numeric($this->faturamento);
        $faturamento = $usaMeta ? $r->metaMes : BigDecimal::of($this->faturamento);
        $lucro = $faturamento ? CalculadoraIndices::lucroProjetado($faturamento, $r->mc, $r->custosFixos) : null;

        return [
            'indices' => $indices,
            'r' => $r,
            'porDiaSemana' => $porDiaSemana,
            'traducao' => $r->metaDia ? $servico->traduzirMeta((string) $r->metaDia->toScale(2, RoundingMode::HalfUp)) : [],
            'faturamentoSimulado' => $faturamento,
            'usaMeta' => $usaMeta,
            'lucro' => $lucro,
            'margemSeguranca' => $faturamento ? CalculadoraIndices::margemSeguranca($faturamento, $r->pontoEquilibrio) : null,
            'payback' => $lucro ? CalculadoraIndices::payback(Configuracao::valor(Configuracao::INVESTIMENTO_INICIAL) ?? '0', $lucro, $indices->custosFixos->depreciacao) : null,
            'depreciacao' => $indices->custosFixos->depreciacao,
            'investimento' => Configuracao::valor(Configuracao::INVESTIMENTO_INICIAL) ?? '0',
            'tituloMes' => self::nomeMes($data),
            'contasDuplicadas' => Configuracao::equipeNasMetas() ? app(EquipeService::class)->contasPessoasDuplicadas($data->year, $data->month) : [],
        ];
    }

    public static function nomeMes(CarbonImmutable $data): string
    {
        return Formato::mes($data);
    }

    private function dataDoMes(): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}$/', (string) $this->mes)
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$this->mes}-01")
            : now()->toImmutable()->startOfMonth();
    }
}
