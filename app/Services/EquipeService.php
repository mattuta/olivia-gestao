<?php

namespace App\Services;

use App\Domain\Equipe\CalculadoraPagamento;
use App\Domain\Equipe\CustoEquipe;
use App\Domain\Equipe\LinhaPagamento;
use App\Domain\Equipe\Presenca;
use App\Domain\Equipe\ResultadoPagamento;
use App\Domain\Equipe\Turnos;
use App\Domain\Indices\LinhaCustoFixo;
use App\Models\Colaborador;
use App\Models\ColaboradorLancamento;
use App\Models\ColaboradorPagamento;
use App\Models\ContaFixa;
use App\Models\EscalaTurno;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * Escala, ponto e pagamento da equipe (fase 21c): ponte entre os models e o domínio `App\Domain\Equipe`.
 */
class EquipeService
{
    /** Segunda-feira da semana da data. */
    public static function inicioSemana(CarbonImmutable $data): CarbonImmutable
    {
        return $data->startOfWeek(CarbonImmutable::MONDAY);
    }

    /**
     * Quem aparece na escala da semana: ativos sem desligamento antes dela, e quem tem turno nela.
     *
     * @return Collection<int, Colaborador>
     */
    public function colaboradoresDaSemana(CarbonImmutable $inicio): Collection
    {
        $fim = $inicio->addDays(6);

        return Colaborador::query()
            ->with(['remuneracoes', 'turnos' => fn ($q) => $q->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])->orderBy('data')->orderBy('inicio')])
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('ativo', true)->where(fn ($q) => $q->whereNull('desligamento')->orWhere('desligamento', '>=', $inicio->toDateString())))
                ->orWhereHas('turnos', fn ($q) => $q->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])))
            ->orderByRaw('coalesce(apelido, nome)')
            ->get();
    }

    /** Custo previsto dos turnos do colaborador (diária e hora; mensal já está no mês). */
    public function custoTurnos(Colaborador $colaborador, Collection $turnos): BigDecimal
    {
        return CalculadoraPagamento::custoTurnos(
            $colaborador->remuneracoes->map->paraDados()->all(),
            $turnos->map->paraDados()->values()->all(),
        );
    }

    /** Horas de um horário, ou null se for inválido (para a prévia no formulário). */
    public static function horasDoHorario(?string $inicio, ?string $fim, mixed $intervalo): ?BigDecimal
    {
        try {
            return filled($inicio) && filled($fim) ? Turnos::horas($inicio, $fim, (int) $intervalo) : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Copia os turnos de uma semana para a seguinte (mesmo dia da semana), sem o ponto. Pula o que já existe igual.
     *
     * @return int turnos criados
     */
    public function copiarSemana(CarbonImmutable $origem, CarbonImmutable $destino): int
    {
        $turnos = EscalaTurno::query()->whereBetween('data', [$origem->toDateString(), $origem->addDays(6)->toDateString()])->get();

        return DB::transaction(function () use ($turnos, $origem, $destino) {
            $criados = 0;

            foreach ($turnos as $turno) {
                $data = $destino->addDays($origem->diffInDays($turno->data));
                $existe = EscalaTurno::query()->where('colaborador_id', $turno->colaborador_id)->whereDate('data', $data)->where('inicio', $turno->inicio)->exists();

                if (! $existe) {
                    EscalaTurno::query()->create([
                        'colaborador_id' => $turno->colaborador_id,
                        'data' => $data->toDateString(),
                        'inicio' => $turno->inicio,
                        'fim' => $turno->fim,
                        'intervalo_minutos' => $turno->intervalo_minutos,
                        'observacao' => $turno->observacao,
                    ]);
                    $criados++;
                }
            }

            return $criados;
        });
    }

    /**
     * Ponto do dia: os turnos ainda a conferir viram "trabalhou" com as horas da escala.
     *
     * @return int turnos conferidos
     */
    public function conferirDia(CarbonImmutable $dia): int
    {
        $turnos = EscalaTurno::query()->whereDate('data', $dia)->whereNull('presenca')->get();

        DB::transaction(fn () => $turnos->each->update(['presenca' => Presenca::Trabalhou]));

        return $turnos->count();
    }

    /** Pagamento calculado agora (com a escala e os lançamentos do mês). */
    public function calcular(Colaborador $colaborador, string $competencia): ResultadoPagamento
    {
        [$de, $ate] = self::limitesMes($competencia);

        return CalculadoraPagamento::calcular(
            $competencia,
            $colaborador->remuneracoes()->get()->map->paraDados()->all(),
            $colaborador->admissao?->toDateTimeImmutable(),
            $colaborador->desligamento?->toDateTimeImmutable(),
            $colaborador->turnos()->whereBetween('data', [$de, $ate])->get()->map->paraDados()->all(),
            $colaborador->lancamentos()->whereBetween('data', [$de, $ate])->get()->map->paraDados()->all(),
        );
    }

    /**
     * Quem entra no pagamento do mês: com vínculo no mês, ou com turno, lançamento ou pagamento nele.
     *
     * @return Collection<int, Colaborador>
     */
    public function colaboradoresDoMes(string $competencia): Collection
    {
        [$de, $ate] = self::limitesMes($competencia);

        return Colaborador::query()
            ->with(['pagamentos' => fn ($q) => $q->where('competencia', $competencia)])
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('ativo', true)
                    ->where(fn ($q) => $q->whereNull('admissao')->orWhere('admissao', '<=', $ate))
                    ->where(fn ($q) => $q->whereNull('desligamento')->orWhere('desligamento', '>=', $de)))
                ->orWhereHas('turnos', fn ($q) => $q->whereBetween('data', [$de, $ate]))
                ->orWhereHas('lancamentos', fn ($q) => $q->whereBetween('data', [$de, $ate]))
                ->orWhereHas('pagamentos', fn ($q) => $q->where('competencia', $competencia)))
            ->orderBy('nome')
            ->get();
    }

    /** Fecha o pagamento do mês com uma cópia do cálculo. Turno a conferir ou total negativo bloqueiam. */
    public function fechar(Colaborador $colaborador, string $competencia, string $dataPagamento, ?string $meio, ?string $observacoes): ColaboradorPagamento
    {
        if ($colaborador->pagamentos()->where('competencia', $competencia)->exists()) {
            throw new LogicException('Este mês já foi fechado.');
        }

        $resultado = $this->calcular($colaborador, $competencia);

        if ($resultado->aConferir > 0) {
            throw new LogicException("Há {$resultado->aConferir} turno(s) a conferir no mês: marque se trabalhou ou faltou antes de fechar.");
        }

        if ($resultado->total->isNegative()) {
            throw new LogicException('O total ficou negativo: os descontos passam do valor do mês.');
        }

        return $colaborador->pagamentos()->create([
            'competencia' => $competencia,
            'data_pagamento' => $dataPagamento,
            'meio' => $meio,
            'base' => (string) $resultado->base,
            'extras' => (string) $resultado->extras,
            'descontos' => (string) $resultado->descontos,
            'total' => (string) $resultado->total,
            'detalhes' => [
                'linhas' => array_map(fn (LinhaPagamento $l) => [
                    'forma' => $l->forma->value,
                    'descricao' => $l->descricao,
                    'unitario' => (string) $l->unitario,
                    'valor' => (string) $l->valor,
                ], $resultado->linhas),
                'lancamentos' => $colaborador->lancamentos()->whereBetween('data', self::limitesMes($competencia))->orderBy('data')->get()
                    ->map(fn (ColaboradorLancamento $l) => ['data' => $l->data->toDateString(), 'tipo' => $l->tipo->value, 'descricao' => $l->descricao, 'valor' => (string) $l->valor])
                    ->all(),
                'dias_trabalhados' => $resultado->diasTrabalhados,
                'horas_trabalhadas' => (string) $resultado->horasTrabalhadas,
                'faltas' => $resultado->faltas,
            ],
            'observacoes' => $observacoes,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Custo previsto de cada pessoa da equipe no mês, com encargos, como linhas dos custos fixos (fase 21d).
     *
     * @return list<LinhaCustoFixo>
     */
    public function custosFixosDoMes(int $ano, int $mes): array
    {
        $competencia = sprintf('%04d-%02d', $ano, $mes);
        [$de] = self::limitesMes($competencia);

        return Colaborador::query()
            ->with('remuneracoes')
            ->where(fn ($q) => $q->where('ativo', true)->orWhere('desligamento', '>=', $de))
            ->orderBy('nome')
            ->get()
            ->map(fn (Colaborador $c) => new LinhaCustoFixo('Equipe: '.$c->nomeCurto(), 'Equipe', $this->previstoNoMes($c, $competencia), 'equipe'))
            ->filter(fn (LinhaCustoFixo $linha) => $linha->valorMensal->isPositive())
            ->values()
            ->all();
    }

    /**
     * Mensal pela remuneração; diária e hora pela média das 4 semanas completas antes desta (só as semanas em que a pessoa
     * teve turno; faltas fora). Sem nenhuma, a escala do próprio mês como está.
     */
    public function previstoNoMes(Colaborador $colaborador, string $competencia): BigDecimal
    {
        $fimReferencia = self::inicioSemana(CarbonImmutable::today())->subDay();
        $inicioReferencia = $fimReferencia->subDays(27);

        $referencia = $colaborador->turnos()
            ->whereBetween('data', [$inicioReferencia->toDateString(), $fimReferencia->toDateString()])
            ->where(fn ($q) => $q->whereNull('presenca')->orWhere('presenca', '!=', Presenca::Faltou->value))
            ->get();
        $semanas = $referencia->map(fn (EscalaTurno $t) => self::inicioSemana(CarbonImmutable::parse($t->data))->toDateString())->unique()->count();

        if ($semanas === 0) {
            $referencia = $colaborador->turnos()
                ->whereBetween('data', self::limitesMes($competencia))
                ->where(fn ($q) => $q->whereNull('presenca')->orWhere('presenca', '!=', Presenca::Faltou->value))
                ->get();
        }

        return CustoEquipe::previstoNoMes(
            $competencia,
            $colaborador->remuneracoes->map->paraDados()->all(),
            $colaborador->admissao?->toDateTimeImmutable(),
            $colaborador->desligamento?->toDateTimeImmutable(),
            $referencia->map->paraDados()->values()->all(),
            $semanas,
        );
    }

    /**
     * Contas fixas da categoria Pessoas vigentes no mês que não parecem pró-labore: com a equipe nas metas,
     * podem estar contando a mesma pessoa duas vezes.
     *
     * @return list<string> nomes
     */
    public function contasPessoasDuplicadas(int $ano, int $mes): array
    {
        [$de, $ate] = self::limitesMes(sprintf('%04d-%02d', $ano, $mes));

        return ContaFixa::query()
            ->where('ativo', true)
            ->where('categoria', 'Pessoas')
            ->where('vigencia_inicio', '<=', $ate)
            ->where(fn ($q) => $q->whereNull('vigencia_fim')->orWhere('vigencia_fim', '>=', $de))
            ->pluck('nome')
            ->reject(fn (string $nome) => preg_match('/pr[oó][\s-]?labore/iu', $nome) === 1)
            ->values()
            ->all();
    }

    /** @return array{string, string} primeiro e último dia do mês ("Y-m-d") */
    public static function limitesMes(string $competencia): array
    {
        $inicio = CarbonImmutable::parse($competencia.'-01');

        return [$inicio->toDateString(), $inicio->endOfMonth()->toDateString()];
    }
}
