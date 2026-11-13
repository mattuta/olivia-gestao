<?php

namespace App\Filament\Pages;

use App\Domain\Indices\Calendario;
use App\Domain\Indices\Cenario;
use App\Filament\Support\SoDono;
use App\Services\IndicesService;
use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use UnitEnum;

/**
 * "E se o aluguel for R$ 1.200?", "e se eu abrir seg–sáb?", "e se o preço subir 10%?" — lado a lado, sem gravar.
 */
class SimuladorCenarios extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Metas';

    protected static ?string $navigationLabel = 'Simulador de cenários';

    protected static ?string $title = 'Simulador de cenários';

    protected static ?string $slug = 'simulador-cenarios';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.simulador-cenarios';

    public ?string $mes = null;

    /** R$ a mais (ou a menos) nos custos fixos. */
    public ?string $ajusteFixos = null;

    /** Variação de preço em % (10 = +10%). */
    public ?string $variacaoPreco = null;

    /** CMV em % (vazio = o atual). */
    public ?string $cmv = null;

    public ?string $lucroDesejado = null;

    /** @var list<string> */
    public array $dias = [];

    public function mount(): void
    {
        $this->mes = now()->format('Y-m');
        $this->dias = array_map('strval', app(IndicesService::class)->diasFuncionamento());
    }

    protected function getViewData(): array
    {
        $servico = app(IndicesService::class);
        $data = preg_match('/^\d{4}-\d{2}$/', (string) $this->mes)
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$this->mes}-01")
            : now()->toImmutable()->startOfMonth();

        $atual = $servico->doMes($data->year, $data->month);

        try {
            $cenario = $servico->doMes(
                $data->year,
                $data->month,
                new Cenario(
                    ajusteFixos: self::numero($this->ajusteFixos),
                    variacaoPreco: self::fracao($this->variacaoPreco),
                    cmv: self::fracao($this->cmv),
                    lucroDesejado: self::numero($this->lucroDesejado),
                ),
                diasFuncionamento: array_map('intval', $this->dias),
            );
        } catch (InvalidArgumentException $erro) {
            return ['atual' => $atual, 'cenario' => null, 'erro' => $erro->getMessage(), 'nomesDias' => Calendario::NOMES_DIAS];
        }

        return ['atual' => $atual, 'cenario' => $cenario, 'erro' => null, 'nomesDias' => Calendario::NOMES_DIAS];
    }

    private static function numero(?string $valor): ?string
    {
        return is_numeric($valor) ? $valor : null;
    }

    private static function fracao(?string $percentual): ?string
    {
        return is_numeric($percentual) ? (string) BigDecimal::of($percentual)->dividedBy(100, 6, RoundingMode::HalfUp) : null;
    }
}
