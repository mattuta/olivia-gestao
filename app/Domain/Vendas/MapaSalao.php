<?php

namespace App\Domain\Vendas;

use DateTimeInterface;

/**
 * Regras do mapa do salão (seção 15.6, fase 19d): a situação de cada mesa e os números
 * a criar em lote. Puro: recebe os dados e devolve o resultado.
 */
final class MapaSalao
{
    /** Limite do "criar de X a Y" (evita criar milhares por engano). */
    public const MAXIMO_EM_LOTE = 100;

    /**
     * Conta aberta → ocupada (a reserva não importa). Reserva de hoje → reservada.
     * Reserva de outro dia → livre: a reserva é só do dia.
     */
    public static function situacao(bool $temContaAberta, ?DateTimeInterface $reservaEm, DateTimeInterface $agora): SituacaoMesa
    {
        if ($temContaAberta) {
            return SituacaoMesa::Ocupada;
        }

        return self::reservaValida($reservaEm, $agora) ? SituacaoMesa::Reservada : SituacaoMesa::Livre;
    }

    /** A reserva vale no dia em que foi marcada (mesma data de `agora`). */
    public static function reservaValida(?DateTimeInterface $reservaEm, DateTimeInterface $agora): bool
    {
        return $reservaEm !== null && $reservaEm->format('Y-m-d') === $agora->format('Y-m-d');
    }

    /** Minutos de atraso de uma reserva de hoje (0 enquanto não passou do horário). */
    public static function minutosAtraso(?DateTimeInterface $reservaEm, DateTimeInterface $agora): int
    {
        if (! self::reservaValida($reservaEm, $agora) || $agora <= $reservaEm) {
            return 0;
        }

        return intdiv($agora->getTimestamp() - $reservaEm->getTimestamp(), 60);
    }

    /**
     * Números de `de` a `ate` que ainda não existem (sem diferenciar maiúsculas), em ordem.
     *
     * @param  list<string>  $existentes
     * @return list<string>
     */
    public static function numerosParaCriar(int $de, int $ate, array $existentes): array
    {
        if ($de < 1 || $ate < $de || $ate - $de + 1 > self::MAXIMO_EM_LOTE) {
            throw VendaInvalida::faixaDeMesasInvalida(self::MAXIMO_EM_LOTE);
        }

        $usados = array_flip(array_map(fn (string $numero) => mb_strtolower(trim($numero)), $existentes));

        return array_values(array_filter(
            array_map('strval', range($de, $ate)),
            fn (string $numero) => ! isset($usados[$numero]),
        ));
    }

    /** Espaços normalizados, até 30 caracteres; vazio é erro. */
    public static function normalizarNumero(string $mesa): string
    {
        $mesa = trim(preg_replace('/\s+/', ' ', $mesa));

        if ($mesa === '') {
            throw VendaInvalida::mesaSemNumero();
        }

        return mb_substr($mesa, 0, 30);
    }
}
