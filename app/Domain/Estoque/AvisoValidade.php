<?php

namespace App\Domain\Estoque;

/**
 * Um aviso de validade (compra ou lote feito na casa), do jeito que aparece no Início e no PDV.
 */
final readonly class AvisoValidade
{
    /** @param  string  $detalhe  "2.000 ml" ou "12 un · feito em 05/12" */
    public function __construct(
        public string $nome,
        public string $validade,
        public int $dias,
        public SituacaoValidade $situacao,
        public string $detalhe,
    ) {}
}
