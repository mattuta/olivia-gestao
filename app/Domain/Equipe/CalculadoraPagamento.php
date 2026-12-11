<?php

namespace App\Domain\Equipe;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Pagamento do mês de um colaborador (fase 21c), pela remuneração vigente em cada dia:
 * diária × dias trabalhados, hora × horas trabalhadas, mensal proporcional aos dias de vínculo no mês;
 * mais extras, menos descontos.
 */
final class CalculadoraPagamento
{
    /**
     * @param  string  $competencia  "2026-12"
     * @param  list<DadosRemuneracao>  $remuneracoes
     * @param  list<DadosTurno>  $turnos  do mês
     * @param  list<DadosLancamento>  $lancamentos  do mês
     */
    public static function calcular(
        string $competencia,
        array $remuneracoes,
        ?DateTimeInterface $admissao,
        ?DateTimeInterface $desligamento,
        array $turnos,
        array $lancamentos,
    ): ResultadoPagamento {
        $trabalhados = array_values(array_filter($turnos, fn (DadosTurno $t) => $t->presenca === Presenca::Trabalhou && self::noMes($t->data, $competencia)));

        $linhas = [];
        $diasCobertos = [];
        foreach ($remuneracoes as $remuneracao) {
            $turnosDaLinha = array_values(array_filter($trabalhados, fn (DadosTurno $t) => $remuneracao->vigenteEm($t->data)));
            foreach ($turnosDaLinha as $turno) {
                $diasCobertos[$turno->data->format('Y-m-d')] = true;
            }

            $linha = match ($remuneracao->forma) {
                FormaRemuneracao::Diaria => self::linhaDiaria($remuneracao, $turnosDaLinha),
                FormaRemuneracao::Hora => self::linhaHora($remuneracao, $turnosDaLinha),
                FormaRemuneracao::Mensal => self::mensalNoMes($remuneracao, $competencia, $admissao, $desligamento),
            };

            if ($linha !== null) {
                $linhas[] = $linha;
            }
        }

        $base = array_reduce($linhas, fn (BigDecimal $soma, LinhaPagamento $l) => $soma->plus($l->valor), BigDecimal::zero());
        $extras = self::soma($lancamentos, TipoLancamento::Extra);
        $descontos = self::soma($lancamentos, TipoLancamento::Desconto);

        $diasTrabalhados = count(array_unique(array_map(fn (DadosTurno $t) => $t->data->format('Y-m-d'), $trabalhados)));
        $semRemuneracao = $diasTrabalhados - count($diasCobertos);
        $doMes = array_filter($turnos, fn (DadosTurno $t) => self::noMes($t->data, $competencia));
        $aConferir = count(array_filter($doMes, fn (DadosTurno $t) => $t->presenca === null));

        $avisos = [];
        if ($semRemuneracao > 0) {
            $avisos[] = "{$semRemuneracao} dia(s) trabalhado(s) sem remuneração cadastrada: não entram no pagamento.";
        }
        if ($aConferir > 0) {
            $avisos[] = "{$aConferir} turno(s) da escala a conferir.";
        }

        return new ResultadoPagamento(
            linhas: $linhas,
            base: $base,
            extras: $extras,
            descontos: $descontos,
            total: $base->plus($extras)->minus($descontos),
            diasTrabalhados: $diasTrabalhados,
            horasTrabalhadas: array_reduce($trabalhados, fn (BigDecimal $soma, DadosTurno $t) => $soma->plus($t->horas), BigDecimal::zero()),
            faltas: count(array_filter($doMes, fn (DadosTurno $t) => $t->presenca === Presenca::Faltou)),
            aConferir: $aConferir,
            avisos: $avisos,
        );
    }

    /**
     * Custo previsto de turnos da escala (todos como se trabalhados; faltas fora): diária por dia, hora por hora.
     * Mensal não entra (já está pago no mês).
     *
     * @param  list<DadosRemuneracao>  $remuneracoes
     * @param  list<DadosTurno>  $turnos
     */
    public static function custoTurnos(array $remuneracoes, array $turnos, bool $comEncargos = false): BigDecimal
    {
        $custo = BigDecimal::zero();
        $diasPagos = [];

        foreach ($turnos as $turno) {
            if ($turno->presenca === Presenca::Faltou) {
                continue;
            }

            $remuneracao = Remuneracoes::vigente($remuneracoes, $turno->data);
            $dia = $turno->data->format('Y-m-d');

            $valor = null;
            if ($remuneracao?->forma === FormaRemuneracao::Hora) {
                $valor = BigDecimal::of($turno->horas)->multipliedBy($remuneracao->valor)->toScale(2, RoundingMode::HalfUp);
            } elseif ($remuneracao?->forma === FormaRemuneracao::Diaria && ! isset($diasPagos[$dia])) {
                $diasPagos[$dia] = true;
                $valor = BigDecimal::of($remuneracao->valor);
            }

            if ($valor !== null) {
                $custo = $custo->plus($comEncargos ? self::comEncargos($valor, $remuneracao->encargos) : $valor);
            }
        }

        return $custo;
    }

    /** valor × (1 + encargos), 2 casas. */
    public static function comEncargos(BigDecimal|string $valor, string $encargos): BigDecimal
    {
        return BigDecimal::of($valor)->multipliedBy(BigDecimal::one()->plus($encargos))->toScale(2, RoundingMode::HalfUp);
    }

    /** @param  list<DadosTurno>  $turnos */
    private static function linhaDiaria(DadosRemuneracao $remuneracao, array $turnos): ?LinhaPagamento
    {
        // vários turnos no mesmo dia = uma diária
        $dias = count(array_unique(array_map(fn (DadosTurno $t) => $t->data->format('Y-m-d'), $turnos)));
        if ($dias === 0) {
            return null;
        }

        $unitario = BigDecimal::of($remuneracao->valor);

        return new LinhaPagamento(FormaRemuneracao::Diaria, $dias.' diária(s)', BigDecimal::of($dias), $unitario, $unitario->multipliedBy($dias));
    }

    /** @param  list<DadosTurno>  $turnos */
    private static function linhaHora(DadosRemuneracao $remuneracao, array $turnos): ?LinhaPagamento
    {
        $horas = array_reduce($turnos, fn (BigDecimal $soma, DadosTurno $t) => $soma->plus($t->horas), BigDecimal::zero());
        if ($horas->isZero()) {
            return null;
        }

        $unitario = BigDecimal::of($remuneracao->valor);

        return new LinhaPagamento(FormaRemuneracao::Hora, str_replace('.', ',', (string) $horas->strippedOfTrailingZeros()).' hora(s)', $horas, $unitario, $horas->multipliedBy($unitario)->toScale(2, RoundingMode::HalfUp));
    }

    /** Linha mensal no mês: valor cheio, ou proporcional aos dias de vigência e vínculo; null fora do mês. */
    public static function mensalNoMes(
        DadosRemuneracao $remuneracao,
        string $competencia,
        ?DateTimeInterface $admissao,
        ?DateTimeInterface $desligamento,
    ): ?LinhaPagamento {
        $inicioMes = new DateTimeImmutable($competencia.'-01');
        $fimMes = $inicioMes->modify('last day of this month');
        $diasMes = (int) $fimMes->format('j');

        $de = max(array_map(fn (DateTimeInterface $d) => $d->format('Y-m-d'), array_filter([$inicioMes, $remuneracao->vigenciaInicio, $admissao])));
        $ate = min(array_map(fn (DateTimeInterface $d) => $d->format('Y-m-d'), array_filter([$fimMes, $remuneracao->vigenciaFim, $desligamento])));

        if ($de > $ate) {
            return null;
        }

        $dias = (int) (new DateTimeImmutable($de))->diff(new DateTimeImmutable($ate))->days + 1;
        $unitario = BigDecimal::of($remuneracao->valor);

        if ($dias === $diasMes) {
            return new LinhaPagamento(FormaRemuneracao::Mensal, 'Mês cheio', null, $unitario, $unitario->toScale(2));
        }

        $periodo = (new DateTimeImmutable($de))->format('d/m').' a '.(new DateTimeImmutable($ate))->format('d/m');

        return new LinhaPagamento(
            FormaRemuneracao::Mensal,
            "{$dias} de {$diasMes} dias ({$periodo})",
            BigDecimal::of($dias),
            $unitario,
            $unitario->multipliedBy($dias)->dividedBy($diasMes, 2, RoundingMode::HalfUp),
        );
    }

    /** @param  list<DadosLancamento>  $lancamentos */
    private static function soma(array $lancamentos, TipoLancamento $tipo): BigDecimal
    {
        return array_reduce(
            array_filter($lancamentos, fn (DadosLancamento $l) => $l->tipo === $tipo),
            fn (BigDecimal $soma, DadosLancamento $l) => $soma->plus($l->valor),
            BigDecimal::zero(),
        );
    }

    private static function noMes(DateTimeInterface $data, string $competencia): bool
    {
        return $data->format('Y-m') === $competencia;
    }
}
