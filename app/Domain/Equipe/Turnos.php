<?php

namespace App\Domain\Equipe;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class Turnos
{
    /**
     * Horas do turno: (fim − início − intervalo), 2 casas. Fim igual ou antes do início = passa da meia-noite.
     *
     * @param  string  $inicio  "08:00"
     * @param  string  $fim  "14:30"
     */
    public static function horas(string $inicio, string $fim, int $intervaloMinutos = 0): BigDecimal
    {
        $minutos = self::minutos($fim) - self::minutos($inicio);
        if ($minutos <= 0) {
            $minutos += 24 * 60;
        }

        if ($intervaloMinutos < 0 || $intervaloMinutos >= $minutos) {
            throw new InvalidArgumentException('O intervalo precisa ser menor que o turno.');
        }

        return BigDecimal::of($minutos - $intervaloMinutos)->dividedBy(60, 2, RoundingMode::HalfUp);
    }

    private static function minutos(string $hora): int
    {
        if (! preg_match('/^([01]\d|2[0-3]):([0-5]\d)/', $hora, $partes)) {
            throw new InvalidArgumentException("Horário inválido: {$hora}.");
        }

        return (int) $partes[1] * 60 + (int) $partes[2];
    }
}
