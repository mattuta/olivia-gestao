<?php

namespace App\Domain\Indices;

/**
 * Pagamento de uma conta fixa numa competência (mês "Y-m").
 */
final readonly class DadosPagamentoConta
{
    public function __construct(
        public int|string $contaId,
        public string $competencia,
        public string $data,
        public string $valor,
    ) {}
}
