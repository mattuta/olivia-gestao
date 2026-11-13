<?php

namespace App\Domain\Indices;

/**
 * Conta fixa com os dados de cobrança: dia de vencimento e desconto por pagamento antecipado.
 */
final readonly class DadosVencimentoConta
{
    /**
     * @param  ?int  $diaVencimento  1–31 (dia que não existe no mês vira o último dia); null = sem dia definido
     * @param  ?int  $mesVencimento  só anual: mês do vencimento (null = mês do início da vigência)
     * @param  ?int  $diaDesconto  último dia para pagar com desconto (null = sem desconto)
     * @param  ?string  $valorComDesconto  valor a pagar até o dia do desconto
     */
    public function __construct(
        public int|string $id,
        public DadosContaFixa $conta,
        public ?int $diaVencimento = null,
        public ?int $mesVencimento = null,
        public ?int $diaDesconto = null,
        public ?string $valorComDesconto = null,
    ) {}

    public function temDesconto(): bool
    {
        return $this->diaDesconto !== null && $this->valorComDesconto !== null;
    }
}
