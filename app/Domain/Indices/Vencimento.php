<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;

/**
 * Uma conta fixa a pagar numa competência, com a situação na data de referência ("hoje").
 */
final readonly class Vencimento
{
    public function __construct(
        public DadosVencimentoConta $dados,
        public string $competencia,
        public ?string $data,
        public ?string $dataDesconto,
        public BigDecimal $valor,
        public ?BigDecimal $valorComDesconto,
        public ?DadosPagamentoConta $pagamento,
        public SituacaoVencimento $situacao,
    ) {}

    public function pago(): bool
    {
        return $this->pagamento !== null;
    }

    /** Valor a pagar se pagar na data (com desconto até o dia limite). */
    public function valorNaData(string $data): BigDecimal
    {
        return $this->valorComDesconto !== null && $this->dataDesconto !== null && $data <= $this->dataDesconto
            ? $this->valorComDesconto
            : $this->valor;
    }

    /** Economia de um pagamento abaixo do valor cheio (nunca negativa). */
    public function economia(): BigDecimal
    {
        if ($this->pagamento === null) {
            return BigDecimal::zero();
        }

        $diferenca = $this->valor->minus($this->pagamento->valor);

        return $diferenca->isPositive() ? $diferenca : BigDecimal::zero();
    }
}
