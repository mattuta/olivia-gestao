<?php

namespace App\Domain\Vendas;

/**
 * Pagamento de uma venda num meio. `valorRecebido` só no dinheiro (troco = recebido − valor).
 */
final readonly class DadosPagamento
{
    public function __construct(
        public int $meioPagamentoId,
        public string $valor,
        public bool $dinheiro = false,
        public ?string $valorRecebido = null,
    ) {}
}
