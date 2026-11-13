<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Dias abertos do mês. Dias da semana como no PHP (`w`): 0 = domingo … 6 = sábado.
 */
final class Calendario
{
    public const NOMES_DIAS = [0 => 'Domingo', 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado'];

    /**
     * @param  list<int>  $diasFuncionamento  ex.: [2, 3, 4, 5, 6, 0] = ter–dom
     * @param  array<string, bool>  $excecoes  'Y-m-d' => aberto? (feriado fechado, dia extra aberto)
     * @return list<DateTimeImmutable>
     */
    public static function diasAbertos(int $ano, int $mes, array $diasFuncionamento, array $excecoes = []): array
    {
        $dia = new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes));
        $abertos = [];

        while ((int) $dia->format('n') === $mes) {
            $aberto = $excecoes[$dia->format('Y-m-d')] ?? in_array((int) $dia->format('w'), $diasFuncionamento, true);

            if ($aberto) {
                $abertos[] = $dia;
            }

            $dia = $dia->modify('+1 day');
        }

        return $abertos;
    }

    /**
     * Σ dos pesos dos dias abertos. Dia sem peso informado vale 1.
     *
     * @param  list<DateTimeInterface>  $dias
     * @param  array<int, string>  $pesos  dia da semana => peso
     */
    public static function somaPesos(array $dias, array $pesos): BigDecimal
    {
        return BigDecimal::sum('0', ...array_map(fn (DateTimeInterface $dia) => self::peso($dia, $pesos), $dias));
    }

    /** @param  array<int, string>  $pesos */
    public static function peso(DateTimeInterface $dia, array $pesos): string
    {
        return (string) ($pesos[(int) $dia->format('w')] ?? '1');
    }

    /** "Mês 1" é o mês da abertura; null antes dela. */
    public static function numeroDoMes(DateTimeInterface $abertura, int $ano, int $mes): ?int
    {
        $numero = ($ano - (int) $abertura->format('Y')) * 12 + $mes - (int) $abertura->format('n') + 1;

        return $numero >= 1 ? $numero : null;
    }
}
