<?php

namespace App\Services;

use App\Domain\Indices\CalculadoraIndices;
use App\Domain\Indices\Calendario;
use App\Domain\Indices\Cenario;
use App\Domain\Indices\IndicesMes;
use App\Domain\Indices\ParametrosIndices;
use App\Models\CalendarioExcecao;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\Equipamento;
use App\Models\FechamentoPagamento;
use App\Models\MeioPagamento;
use App\Models\PeriodoVenda;
use App\Models\VendaPeriodo;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;

/**
 * Liga contas fixas, equipamentos, meios de pagamento, calendário e configurações à CalculadoraIndices.
 */
class IndicesService
{
    public function __construct(private CmvGeralService $cmvGeral) {}

    /**
     * @param  ?list<int>  $diasFuncionamento  substitui os dias configurados (simulador: "e se abrir seg–sáb?")
     */
    public function doMes(int $ano, int $mes, ?Cenario $cenario = null, ?array $diasFuncionamento = null): IndicesMes
    {
        $custosFixos = CalculadoraIndices::custosFixos(
            ContaFixa::query()->where('ativo', true)->get()->map->paraDados(),
            Equipamento::all()->map->paraDados(),
            $ano,
            $mes,
            Configuracao::equipeNasMetas() ? app(EquipeService::class)->custosFixosDoMes($ano, $mes) : [],
        );

        $meios = MeioPagamento::query()->where('ativo', true)->get()->map->paraDados();
        [$cmv, $origemCmv] = $this->cmv();

        $dias = Calendario::diasAbertos($ano, $mes, $diasFuncionamento ?? $this->diasFuncionamento(), $this->excecoes($ano, $mes));
        $pesos = $this->pesos();

        $parametros = new ParametrosIndices(
            custosFixos: (string) $custosFixos->total,
            cmv: $cmv,
            taxaMedia: (string) CalculadoraIndices::taxaMedia($meios),
            perdas: Configuracao::valor(Configuracao::PERDAS_PERCENTUAL),
            lucroDesejado: Configuracao::valor(Configuracao::LUCRO_DESEJADO_MENSAL) ?? '0',
            diasAbertos: count($dias),
            ticketMedio: Configuracao::valor(Configuracao::TICKET_MEDIO_ESTIMADO) ?: null,
            outrosVariaveis: Configuracao::valor(Configuracao::OUTROS_VARIAVEIS_PERCENTUAL) ?? '0',
        );

        if ($cenario !== null) {
            $parametros = $cenario->aplicar($parametros);
        }

        $resultado = CalculadoraIndices::calcular($parametros);
        $somaPesos = Calendario::somaPesos($dias, $pesos);

        return new IndicesMes(
            ano: $ano,
            mes: $mes,
            numeroMes: ($abertura = $this->dataAbertura()) ? Calendario::numeroDoMes($abertura, $ano, $mes) : null,
            custosFixos: $custosFixos,
            somaParticipacoes: CalculadoraIndices::somaParticipacoes($meios),
            origemCmv: $origemCmv,
            parametros: $parametros,
            resultado: $resultado,
            metasPorDia: array_map(fn ($dia) => [
                'data' => $dia,
                'peso' => Calendario::peso($dia, $pesos),
                'meta' => $resultado->metaMes ? CalculadoraIndices::metaDiaPorPeso($resultado->metaMes, Calendario::peso($dia, $pesos), $somaPesos) : null,
            ], $dias),
            somaPesos: $somaPesos,
        );
    }

    /**
     * Doze meses a partir do mês da abertura (ou do mês atual, sem abertura).
     *
     * @return list<IndicesMes>
     */
    public function projecao(?int $ano = null, ?int $mes = null, int $meses = 12): array
    {
        $inicio = $ano && $mes
            ? CarbonImmutable::create($ano, $mes)
            : CarbonImmutable::instance($this->dataAbertura() ?? now())->startOfMonth();

        return array_map(function (int $i) use ($inicio) {
            $data = $inicio->addMonthsNoOverflow($i);

            return $this->doMes($data->year, $data->month);
        }, range(0, $meses - 1));
    }

    /**
     * Quantidades do mix do período do CMV que somam o faturamento da meta ("R$ 352 ≈ 40 cafés + …").
     *
     * @return array<string, int>
     */
    public function traduzirMeta(string $meta): array
    {
        $periodo = $this->periodoCmv();

        if ($periodo === null) {
            return [];
        }

        return CalculadoraIndices::traduzirMeta($meta, $periodo->vendas()->with('produto')->get()
            ->map(fn (VendaPeriodo $venda) => [
                'nome' => $venda->produto->nome,
                'quantidade' => (string) $venda->quantidade,
                'preco' => (string) $venda->produto->preco_venda,
            ]));
    }

    public function dataAbertura(): ?CarbonImmutable
    {
        $data = Configuracao::valor(Configuracao::DATA_ABERTURA);

        return $data ? CarbonImmutable::parse($data) : null;
    }

    /** @return list<int> */
    public function diasFuncionamento(): array
    {
        return array_map('intval', Configuracao::json(Configuracao::DIAS_FUNCIONAMENTO));
    }

    /** @return array<int, string> */
    public function pesos(): array
    {
        return collect(Configuracao::json(Configuracao::PESOS_DIA))
            ->mapWithKeys(fn ($peso, $dia) => [(int) $dia => (string) $peso])
            ->all();
    }

    /**
     * Participação real dos meios ativos pelo que os fechamentos dos últimos dias receberam.
     * Meio ativo sem recebimento fica com 0; inativo que recebeu fica de fora (listado em "inativos").
     *
     * @return array{participacoes: array<int, BigDecimal>, fechamentos: int, inativos: list<string>}
     */
    public function participacoesReais(int $dias = 90, ?CarbonImmutable $hoje = null): array
    {
        $hoje ??= CarbonImmutable::today();
        $pagamentos = FechamentoPagamento::query()
            ->whereHas('fechamento', fn ($q) => $q
                ->where('data', '>=', $hoje->subDays($dias)->toDateTimeString())
                ->where('data', '<=', $hoje->endOfDay()->toDateTimeString()))
            ->with('meioPagamento')
            ->get();

        $valores = MeioPagamento::query()->where('ativo', true)->orderBy('nome')->pluck('id')
            ->mapWithKeys(fn (int $id) => [$id => BigDecimal::zero()])
            ->all();
        $inativos = [];

        foreach ($pagamentos as $pagamento) {
            if (array_key_exists($pagamento->meio_pagamento_id, $valores)) {
                $valores[$pagamento->meio_pagamento_id] = $valores[$pagamento->meio_pagamento_id]->plus($pagamento->valor);
            } elseif (BigDecimal::of($pagamento->valor)->isPositive()) {
                $inativos[$pagamento->meioPagamento->nome] = true;
            }
        }

        return [
            'participacoes' => CalculadoraIndices::participacoesReais($valores),
            'fechamentos' => $pagamentos->pluck('fechamento_diario_id')->unique()->count(),
            'inativos' => array_keys($inativos),
        ];
    }

    public function periodoCmv(): ?PeriodoVenda
    {
        $id = Configuracao::valor(Configuracao::CMV_PERIODO_VENDA_ID);

        return $id ? PeriodoVenda::find($id) : null;
    }

    /** @return array{0: string, 1: string} CMV (fração) e a origem dele */
    private function cmv(): array
    {
        $periodo = $this->periodoCmv();
        $cmvGeral = $periodo ? $this->cmvGeral->doPeriodo($periodo)->cmvGeral : null;

        if ($cmvGeral !== null) {
            return [(string) $cmvGeral, "CMV geral do período \"{$periodo->nome}\""];
        }

        return [Configuracao::valor(Configuracao::CMV_PADRAO), 'CMV informado na configuração'];
    }

    /** @return array<string, bool> */
    private function excecoes(int $ano, int $mes): array
    {
        $inicio = CarbonImmutable::create($ano, $mes);

        return CalendarioExcecao::query()
            ->whereBetween('data', [$inicio->toDateTimeString(), $inicio->endOfMonth()->toDateTimeString()])
            ->get()
            ->mapWithKeys(fn (CalendarioExcecao $excecao) => [$excecao->data->toDateString() => $excecao->aberto])
            ->all();
    }
}
