<?php

namespace App\Domain\Equipe;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Custo previsto de um colaborador no mês, com encargos, para os custos fixos das metas (fase 21d).
 *
 * mensal        = valor do mês (proporcional ao vínculo, como no pagamento) × (1 + encargos)
 * diária / hora = custo semanal médio da escala de referência × dias_do_mês ÷ 7 × (1 + encargos)
 */
final class CustoEquipe
{
    /**
     * @param  list<DadosRemuneracao>  $remuneracoes
     * @param  list<DadosTurno>  $turnosReferencia  semanas de referência (faltas não contam)
     * @param  int  $semanasReferencia  quantas semanas os turnos de referência cobrem; 0 = usa os turnos como o mês inteiro
     */
    public static function previstoNoMes(
        string $competencia,
        array $remuneracoes,
        ?DateTimeInterface $admissao,
        ?DateTimeInterface $desligamento,
        array $turnosReferencia,
        int $semanasReferencia,
    ): BigDecimal {
        $total = BigDecimal::zero();
        $temDiariaOuHora = false;

        foreach ($remuneracoes as $remuneracao) {
            if ($remuneracao->forma === FormaRemuneracao::Mensal) {
                $linha = CalculadoraPagamento::mensalNoMes($remuneracao, $competencia, $admissao, $desligamento);
                if ($linha !== null) {
                    $total = $total->plus(CalculadoraPagamento::comEncargos($linha->valor, $remuneracao->encargos));
                }
            } elseif (self::vigenteNoMes($remuneracao, $competencia, $admissao, $desligamento)) {
                $temDiariaOuHora = true;
            }
        }

        if (! $temDiariaOuHora || $turnosReferencia === []) {
            return $total;
        }

        $custo = CalculadoraPagamento::custoTurnos($remuneracoes, $turnosReferencia, comEncargos: true);

        if ($semanasReferencia > 0) {
            $diasMes = (int) (new DateTimeImmutable($competencia.'-01'))->format('t');
            $custo = $custo->multipliedBy($diasMes)->dividedBy($semanasReferencia * 7, 2, RoundingMode::HalfUp);
        }

        return $total->plus($custo);
    }

    /** A linha de remuneração vale em algum dia do mês dentro do vínculo. */
    private static function vigenteNoMes(DadosRemuneracao $remuneracao, string $competencia, ?DateTimeInterface $admissao, ?DateTimeInterface $desligamento): bool
    {
        $inicioMes = $competencia.'-01';
        $fimMes = (new DateTimeImmutable($inicioMes))->modify('last day of this month')->format('Y-m-d');

        $de = max(array_map(fn ($d) => $d instanceof DateTimeInterface ? $d->format('Y-m-d') : $d, array_filter([$inicioMes, $remuneracao->vigenciaInicio, $admissao])));
        $ate = min(array_map(fn ($d) => $d instanceof DateTimeInterface ? $d->format('Y-m-d') : $d, array_filter([$fimMes, $remuneracao->vigenciaFim, $desligamento])));

        return $de <= $ate;
    }
}
