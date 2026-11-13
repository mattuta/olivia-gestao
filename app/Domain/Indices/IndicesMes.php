<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use DateTimeImmutable;

/**
 * Tudo o que o painel do mês mostra: entradas usadas e índices calculados.
 */
final readonly class IndicesMes
{
    /**
     * @param  ?int  $numeroMes  "mês N" contado da abertura; null sem data de abertura ou antes dela
     * @param  string  $origemCmv  de onde veio o CMV (período de venda ou valor informado)
     * @param  list<array{data: DateTimeImmutable, peso: string, meta: ?BigDecimal}>  $metasPorDia
     */
    public function __construct(
        public int $ano,
        public int $mes,
        public ?int $numeroMes,
        public ResultadoCustosFixos $custosFixos,
        public BigDecimal $somaParticipacoes,
        public string $origemCmv,
        public ParametrosIndices $parametros,
        public ResultadoIndices $resultado,
        public array $metasPorDia,
        public BigDecimal $somaPesos,
    ) {}
}
