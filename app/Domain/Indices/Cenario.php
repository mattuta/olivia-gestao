<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * "E se…?" do simulador: alterações sobre os parâmetros do mês, sem gravar nada.
 */
final readonly class Cenario
{
    /**
     * @param  ?string  $ajusteFixos  R$ somados aos custos fixos (ex.: +200 de aluguel)
     * @param  ?string  $variacaoPreco  fração (0.10 = preços +10%): CMV ÷ (1 + v) e ticket × (1 + v)
     * @param  ?string  $cmv  CMV % substituto (fração), aplicado antes da variação de preço
     * @param  ?int  $diasAbertos  dias abertos do mês no cenário (ex.: abrir seg–sáb)
     */
    public function __construct(
        public ?string $ajusteFixos = null,
        public ?string $variacaoPreco = null,
        public ?string $cmv = null,
        public ?string $lucroDesejado = null,
        public ?int $diasAbertos = null,
    ) {}

    public function aplicar(ParametrosIndices $base): ParametrosIndices
    {
        $alteracoes = ['cmv' => $this->cmv ?? $base->cmv];

        if ($this->ajusteFixos !== null) {
            $alteracoes['custosFixos'] = (string) BigDecimal::of($base->custosFixos)->plus($this->ajusteFixos);
        }

        if ($this->variacaoPreco !== null) {
            $fator = BigDecimal::one()->plus($this->variacaoPreco);

            if (! $fator->isPositive()) {
                throw new InvalidArgumentException('A variação de preço precisa ser maior que −100%.');
            }

            $alteracoes['cmv'] = (string) BigDecimal::of($alteracoes['cmv'])
                ->dividedBy($fator, CalculadoraIndices::ESCALA, RoundingMode::HalfUp);

            if ($base->ticketMedio !== null) {
                $alteracoes['ticketMedio'] = (string) BigDecimal::of($base->ticketMedio)->multipliedBy($fator);
            }
        }

        if ($this->lucroDesejado !== null) {
            $alteracoes['lucroDesejado'] = $this->lucroDesejado;
        }

        if ($this->diasAbertos !== null) {
            $alteracoes['diasAbertos'] = $this->diasAbertos;
        }

        return $base->com(...$alteracoes);
    }
}
