<?php

namespace App\Domain\Cardapio;

use App\Domain\Indices\CalculadoraIndices;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Sugestão de produção do dia (seção 4 de docs/06-indices-e-projecoes.md):
 * média vendida no mesmo dia da semana nas últimas 4 semanas + margem de segurança − sobra reaproveitável.
 */
final class SugestorProducao
{
    public const SEMANAS = 4;

    /**
     * @param  list<string>  $vendidos  quantidade vendida em cada dia de referência com dado
     * @param  string  $margemSeguranca  fração (0.10 = +10%)
     */
    public static function sugerir(array $vendidos, string $margemSeguranca, string $reaproveitavel = '0'): SugestaoProducao
    {
        $reaproveitavel = BigDecimal::of($reaproveitavel);

        if ($vendidos === []) {
            return new SugestaoProducao(null, 0, $reaproveitavel, null);
        }

        $media = BigDecimal::sum(...$vendidos)->dividedBy(count($vendidos), CalculadoraIndices::ESCALA, RoundingMode::HalfUp);
        $bruta = $media->multipliedBy(BigDecimal::one()->plus($margemSeguranca))->minus($reaproveitavel);

        return new SugestaoProducao(
            media: $media,
            dias: count($vendidos),
            reaproveitavel: $reaproveitavel,
            quantidade: $bruta->isPositive() ? $bruta->toScale(0, RoundingMode::Ceiling)->toInt() : 0,
        );
    }

    /**
     * Os mesmos dias da semana nas semanas anteriores (D−7, D−14, …).
     *
     * @return list<DateTimeImmutable>
     */
    public static function datasReferencia(DateTimeInterface $dia, int $semanas = self::SEMANAS): array
    {
        $dia = DateTimeImmutable::createFromInterface($dia);

        return array_map(fn (int $semana) => $dia->modify('-'.(7 * $semana).' days'), range(1, $semanas));
    }
}
