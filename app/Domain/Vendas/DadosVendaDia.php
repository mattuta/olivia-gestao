<?php

namespace App\Domain\Vendas;

/**
 * Venda de um caixa do dia, como entra na consolidação do fechamento.
 */
final readonly class DadosVendaDia
{
    /**
     * @param  list<DadosItemVenda>  $itens
     * @param  array<int, string>  $pagamentos  meio_pagamento_id => valor (sem o troco)
     */
    public function __construct(
        public StatusVenda $status,
        public string $total,
        public array $itens,
        public array $pagamentos,
    ) {}
}
