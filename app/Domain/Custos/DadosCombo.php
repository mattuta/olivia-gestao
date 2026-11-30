<?php

namespace App\Domain\Custos;

/**
 * Combo: produtos vendidos juntos por um preço só.
 */
final readonly class DadosCombo
{
    /**
     * @param  string  $cmvAlvo  fração (0.30 = 30%)
     * @param  list<DadosItemCombo>  $itens
     */
    public function __construct(
        public string $nome,
        public string $precoVenda,
        public string $cmvAlvo,
        public array $itens,
    ) {}
}
