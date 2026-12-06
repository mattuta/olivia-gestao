<?php

namespace App\Domain\Estoque;

use Brick\Math\BigDecimal;
use DateTimeImmutable;

/**
 * Quanto ainda resta de cada compra com validade (seção 16 de docs/02-dominio-e-calculos.md).
 *
 * O saldo do insumo é distribuído do lote mais novo para o mais antigo (o mais antigo sai primeiro).
 * Lote encerrado ("Já acabou") também recebe a sua parte, mas não aparece: assim marcar um lote
 * não faz reaparecer um lote ainda mais antigo.
 */
final class CalculadoraValidade
{
    /**
     * @param  list<DadosLote>  $lotes  todas as compras do insumo (com ou sem validade)
     * @return list<LoteValidade> lotes com validade, não encerrados e com saldo, da validade mais próxima para a mais distante
     */
    public static function lotes(BigDecimal $saldo, array $lotes, string $hoje, int $diasAviso): array
    {
        usort($lotes, fn (DadosLote $a, DadosLote $b) => [$b->data, $b->ordem] <=> [$a->data, $a->ordem]);

        $resta = $saldo->isPositive() ? $saldo : BigDecimal::zero();
        $resultado = [];

        foreach ($lotes as $lote) {
            $parte = BigDecimal::min($resta, BigDecimal::of($lote->quantidade));
            $resta = $resta->minus($parte);

            if ($lote->validade === null || $lote->encerrado || ! $parte->isPositive()) {
                continue;
            }

            $dias = self::dias($hoje, $lote->validade);
            $resultado[] = new LoteValidade($lote->id, $lote->validade, $parte, $dias, self::situacao($dias, $diasAviso));
        }

        usort($resultado, fn (LoteValidade $a, LoteValidade $b) => [$a->validade, $a->id] <=> [$b->validade, $b->id]);

        return $resultado;
    }

    public static function situacao(int $dias, int $diasAviso): SituacaoValidade
    {
        return match (true) {
            $dias < 0 => SituacaoValidade::Vencido,
            $dias === 0 => SituacaoValidade::VenceHoje,
            $dias <= $diasAviso => SituacaoValidade::Vencendo,
            default => SituacaoValidade::Ok,
        };
    }

    /** Dias corridos de hoje até a validade. */
    public static function dias(string $hoje, string $validade): int
    {
        $diferenca = (new DateTimeImmutable($hoje))->diff(new DateTimeImmutable($validade));

        return $diferenca->invert ? -$diferenca->days : $diferenca->days;
    }
}
