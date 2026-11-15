<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\CalculadoraFicha;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * O mix estimado de um dia levado à meta e ao mês:
 * cobertura = faturamento do dia ÷ meta do dia (média); mês = dia × dias abertos; resultado = MC do mês − custos fixos.
 */
final readonly class ProjecaoMix
{
    public function __construct(
        public ?BigDecimal $metaDia,
        public ?BigDecimal $cobertura,
        public int $diasAbertos,
        public BigDecimal $faturamentoMes,
        public BigDecimal $margemMes,
        public BigDecimal $custosFixos,
        public BigDecimal $resultadoMes,
    ) {}

    public static function de(ResumoMix $mix, ?string $metaDia, int $diasAbertos, string $custosFixos): self
    {
        $meta = $metaDia === null ? null : BigDecimal::of($metaDia);
        $margemMes = $mix->margemContribuicao->multipliedBy($diasAbertos);

        return new self(
            metaDia: $meta,
            cobertura: $meta?->isPositive() ? $mix->faturamento->dividedBy($meta, CalculadoraFicha::ESCALA_RAZAO, RoundingMode::HalfUp) : null,
            diasAbertos: $diasAbertos,
            faturamentoMes: $mix->faturamento->multipliedBy($diasAbertos),
            margemMes: $margemMes,
            custosFixos: BigDecimal::of($custosFixos),
            resultadoMes: $margemMes->minus($custosFixos),
        );
    }
}
