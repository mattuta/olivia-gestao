<?php

namespace App\Services;

use App\Domain\Cardapio\CalculadoraCardapio;
use App\Domain\Cardapio\LinhaAbc;
use App\Domain\Cardapio\ResultadoMatriz;
use App\Domain\Cardapio\SugestaoProducao;
use App\Domain\Cardapio\SugestorProducao;
use App\Domain\Indices\CalculadoraAcompanhamento;
use App\Domain\Indices\DestinoSobra;
use App\Domain\Indices\LinhaDiaSemana;
use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;

/**
 * Inteligência de cardápio e produção: sugestão do dia, curva ABC, matriz de engenharia e comparativo por dia da semana.
 */
class CardapioService
{
    public function __construct(
        private CmvGeralService $cmvGeral,
        private IndicesService $indices,
    ) {}

    /**
     * Sugestão para cada produto ativo marcado como "produzido antes de abrir".
     *
     * Vendido num dia de referência = quantidade lançada no fechamento; sem ela, produzido − sobra;
     * se o fechamento tem vendas de outros produtos mas não deste, 0; sem fechamento, o dia não entra.
     *
     * @return list<array{produto: Produto, sugestao: SugestaoProducao, historico: list<array{data: CarbonImmutable, vendido: ?string}>}>
     */
    public function sugestaoProducao(?CarbonImmutable $dia = null): array
    {
        $dia ??= CarbonImmutable::today();
        $datas = array_map(fn ($data) => CarbonImmutable::instance($data), SugestorProducao::datasReferencia($dia));
        $fechamentos = FechamentoDiario::query()
            ->with(['vendas', 'sobras'])
            ->where(function ($query) use ($datas) {
                foreach ($datas as $data) {
                    $query->orWhereDate('data', $data);
                }
            })
            ->get()
            ->keyBy(fn (FechamentoDiario $f) => $f->data->toDateString());

        $anterior = FechamentoDiario::query()->with('sobras')
            ->where('data', '<', $dia->startOfDay()->toDateTimeString())
            ->orderByDesc('data')
            ->first();

        $margem = Configuracao::valor(Configuracao::MARGEM_SEGURANCA_PRODUCAO);

        return Produto::query()->where('ativo', true)->where('producao_antecipada', true)->orderBy('nome')->get()
            ->map(function (Produto $produto) use ($datas, $fechamentos, $anterior, $margem) {
                $historico = array_map(fn (CarbonImmutable $data) => [
                    'data' => $data,
                    'vendido' => self::vendido($fechamentos->get($data->toDateString()), $produto->id),
                ], $datas);

                // Sobra reaproveitável do último fechamento antes do dia
                $reaproveitavel = (string) BigDecimal::sum('0', ...($anterior?->sobras ?? collect())
                    ->filter(fn ($sobra) => $sobra->produto_id === $produto->id && $sobra->destino === DestinoSobra::Reaproveitado)
                    ->map(fn ($sobra) => (string) $sobra->sobra)
                    ->all());

                return [
                    'produto' => $produto,
                    'sugestao' => SugestorProducao::sugerir(
                        array_values(array_filter(array_column($historico, 'vendido'), fn ($v) => $v !== null)),
                        $margem,
                        $reaproveitavel,
                    ),
                    'historico' => $historico,
                ];
            })
            ->values()
            ->all();
    }

    /** @return list<LinhaAbc> */
    public function abc(PeriodoVenda $periodo): array
    {
        return CalculadoraCardapio::abc($this->cmvGeral->doPeriodo($periodo)->linhas);
    }

    public function matriz(PeriodoVenda $periodo): ResultadoMatriz
    {
        return CalculadoraCardapio::matriz($this->cmvGeral->doPeriodo($periodo)->linhas);
    }

    /**
     * Comparativo por dia da semana nas últimas N semanas. MC e custo fixo por dia são os do mês de hoje.
     *
     * @return array{linhas: list<LinhaDiaSemana>, custoFixoPorDia: ?BigDecimal, mc: BigDecimal, fechamentos: int}
     */
    public function comparativoDias(int $semanas = 8, ?CarbonImmutable $hoje = null): array
    {
        $hoje ??= CarbonImmutable::today();
        $fechamentos = FechamentoDiario::query()
            ->where('data', '>=', $hoje->subWeeks($semanas)->startOfDay()->toDateTimeString())
            ->where('data', '<=', $hoje->endOfDay()->toDateTimeString())
            ->get();

        $metas = [];

        foreach ($fechamentos->map(fn ($f) => $f->data->format('Y-m'))->unique() as $mes) {
            [$ano, $numero] = array_map('intval', explode('-', $mes));

            foreach ($this->indices->doMes($ano, $numero)->metasPorDia as $dia) {
                $metas[$dia['data']->format('Y-m-d')] = $dia['meta'];
            }
        }

        $atual = $this->indices->doMes($hoje->year, $hoje->month)->resultado;

        return [
            'linhas' => CalculadoraAcompanhamento::porDiaDaSemana($fechamentos->map->paraDados(), $metas, $atual->mc, $atual->custoFixoPorDia),
            'custoFixoPorDia' => $atual->custoFixoPorDia,
            'mc' => $atual->mc,
            'fechamentos' => $fechamentos->count(),
        ];
    }

    /**
     * Vendido no fechamento: quantidade lançada; sem ela, produzido − sobra; com vendas de outros produtos, 0; sem dado, null.
     * Também usado na baixa do estoque pelas vendas.
     */
    public static function vendido(?FechamentoDiario $fechamento, int $produtoId): ?string
    {
        if ($fechamento === null) {
            return null;
        }

        $venda = $fechamento->vendas->firstWhere('produto_id', $produtoId);

        if ($venda !== null) {
            return (string) $venda->quantidade;
        }

        $sobras = $fechamento->sobras->where('produto_id', $produtoId);

        if ($sobras->isNotEmpty()) {
            $vendido = BigDecimal::sum('0', ...$sobras->map(fn ($s) => BigDecimal::of($s->produzido)->minus($s->sobra))->all());

            return (string) BigDecimal::max($vendido, BigDecimal::zero());
        }

        return $fechamento->vendas->isNotEmpty() ? '0' : null;
    }
}
