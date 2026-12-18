<?php

namespace App\Domain\Indices;

final readonly class DadosMaquininha
{
    /**
     * @param  array<string, string>  $taxas  modalidade (valor de ModalidadePagamento) → fração (0.0137 = 1,37%)
     * @param  ?int  $mesesDiluir  em quantos meses o preço da máquina é dividido (obrigatório com preço > 0)
     */
    public function __construct(
        public int $id,
        public string $nome,
        public array $taxas,
        public string $mensalidade = '0',
        public string $precoMaquina = '0',
        public ?int $mesesDiluir = null,
        public bool $atual = false,
    ) {}
}
