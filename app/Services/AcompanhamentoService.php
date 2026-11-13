<?php

namespace App\Services;

use App\Domain\Indices\CalculadoraAcompanhamento;
use App\Domain\Indices\IndicesMes;
use App\Domain\Indices\ResultadoAcompanhamento;
use App\Domain\Indices\ResultadoPerda;
use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\FechamentoVenda;
use App\Models\PeriodoVenda;
use App\Models\ProducaoSobra;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fechamento do dia × metas: realizado do mês, "hoje", perda real, mix automático e pesos reais.
 */
class AcompanhamentoService
{
    public function __construct(private IndicesService $indices) {}

    /**
     * @return array{indices: IndicesMes, acompanhamento: ResultadoAcompanhamento, perda: ResultadoPerda}
     */
    public function doMes(int $ano, int $mes, ?DateTimeInterface $hoje = null): array
    {
        $indices = $this->indices->doMes($ano, $mes);
        $fechamentos = $this->fechamentosDoMes($ano, $mes);
        $acompanhamento = CalculadoraAcompanhamento::doMes(
            $indices->metasPorDia,
            $fechamentos->map->paraDados(),
            $hoje ?? CarbonImmutable::today(),
        );

        $sobras = ProducaoSobra::query()->with('produto')
            ->whereIn('fechamento_diario_id', $fechamentos->modelKeys())
            ->get()
            ->map->paraDados();

        return [
            'indices' => $indices,
            'acompanhamento' => $acompanhamento,
            'perda' => CalculadoraAcompanhamento::perda($sobras, $acompanhamento->realizado),
        ];
    }

    /**
     * O dia de hoje para a tela inicial: meta, realizado, quanto falta e clientes estimados.
     *
     * @return array{data: CarbonImmutable, aberto: bool, meta: ?BigDecimal, realizado: ?BigDecimal, falta: ?BigDecimal,
     *     clientes: ?int, ticket: ?BigDecimal, ticketReal: bool, fechamento: ?FechamentoDiario, mes: array}
     */
    public function hoje(?CarbonImmutable $hoje = null): array
    {
        $hoje ??= CarbonImmutable::today();
        $mes = $this->doMes($hoje->year, $hoje->month, $hoje);
        $diaHoje = collect($mes['indices']->metasPorDia)->first(fn (array $dia) => $dia['data']->format('Y-m-d') === $hoje->toDateString());
        $fechamento = FechamentoDiario::query()->whereDate('data', $hoje)->first();
        $meta = $diaHoje['meta'] ?? null;
        $realizado = $fechamento ? BigDecimal::of($fechamento->faturamento_total) : null;

        $ticket = $mes['acompanhamento']->ticketMedio;
        $ticketReal = $ticket !== null;
        $ticket ??= ($estimado = Configuracao::valor(Configuracao::TICKET_MEDIO_ESTIMADO)) ? BigDecimal::of($estimado) : null;
        $falta = $meta ? BigDecimal::max($meta->minus($realizado ?? 0), BigDecimal::zero()) : null;

        return [
            'data' => $hoje,
            'aberto' => $diaHoje !== null,
            'meta' => $meta,
            'realizado' => $realizado,
            'falta' => $falta,
            'clientes' => $falta && $ticket?->isPositive() ? $falta->dividedBy($ticket, 0, RoundingMode::Ceiling)->toInt() : null,
            'ticket' => $ticket,
            'ticketReal' => $ticketReal,
            'fechamento' => $fechamento,
            'mes' => $mes,
        ];
    }

    /**
     * Mantém o período de venda automático do mês ("Fechamentos — Novembro/2026") com a soma das vendas
     * por produto dos fechamentos. Sem vendas no mês, o período automático é removido.
     */
    public function sincronizarMix(DateTimeInterface|string $data): void
    {
        $inicio = CarbonImmutable::parse($data)->startOfMonth();
        $fim = $inicio->endOfMonth();

        $quantidades = FechamentoVenda::query()
            ->join('fechamentos_diarios', 'fechamentos_diarios.id', '=', 'fechamento_vendas.fechamento_diario_id')
            ->whereBetween('fechamentos_diarios.data', [$inicio->toDateTimeString(), $fim->toDateTimeString()])
            ->groupBy('fechamento_vendas.produto_id')
            ->selectRaw('fechamento_vendas.produto_id, sum(fechamento_vendas.quantidade) as total')
            ->pluck('total', 'produto_id');

        $periodo = PeriodoVenda::query()
            ->where('automatico', true)
            ->whereDate('data_inicio', $inicio)
            ->first();

        DB::transaction(function () use ($periodo, $quantidades, $inicio, $fim) {
            if ($quantidades->isEmpty()) {
                $periodo?->vendas()->delete();
                $periodo?->delete();

                return;
            }

            $periodo ??= PeriodoVenda::query()->create([
                'nome' => 'Fechamentos — '.Formato::mes($inicio),
                'data_inicio' => $inicio->toDateString(),
                'data_fim' => $fim->toDateString(),
                'automatico' => true,
                'observacoes' => 'Mantido pelo sistema com as vendas por produto dos fechamentos do dia.',
            ]);

            $periodo->vendas()->whereNotIn('produto_id', $quantidades->keys())->delete();

            foreach ($quantidades as $produtoId => $total) {
                $periodo->vendas()->updateOrCreate(['produto_id' => $produtoId], ['quantidade' => (string) $total]);
            }
        });
    }

    /**
     * Pesos por dia da semana pelas médias reais das últimas semanas.
     *
     * @return array{pesos: array<int, string>, faltam: list<int>, fechamentos: int}
     */
    public function pesosReais(int $semanas = 8, ?CarbonImmutable $hoje = null): array
    {
        $hoje ??= CarbonImmutable::today();
        $fechamentos = FechamentoDiario::query()
            ->where('data', '>=', $hoje->subWeeks($semanas)->toDateTimeString())
            ->where('data', '<=', $hoje->endOfDay()->toDateTimeString())
            ->get();

        $pesos = CalculadoraAcompanhamento::pesosPorMedia($fechamentos->map->paraDados());

        return [
            'pesos' => $pesos,
            'faltam' => array_values(array_diff($this->indices->diasFuncionamento(), array_keys($pesos))),
            'fechamentos' => $fechamentos->count(),
        ];
    }

    /** @return Collection<int, FechamentoDiario> */
    private function fechamentosDoMes(int $ano, int $mes)
    {
        $inicio = CarbonImmutable::create($ano, $mes);

        return FechamentoDiario::query()
            ->whereBetween('data', [$inicio->toDateTimeString(), $inicio->endOfMonth()->toDateTimeString()])
            ->orderBy('data')
            ->get();
    }
}
