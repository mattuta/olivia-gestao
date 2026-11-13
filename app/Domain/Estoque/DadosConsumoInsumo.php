<?php

namespace App\Domain\Estoque;

/**
 * Um insumo entre dois inventários: o que havia, o que foi comprado e o que sobrou (quantidades na unidade base).
 * $contadoNoInicial/$contadoNoFinal = false: não estava no inventário e entra como 0 (com aviso).
 */
final readonly class DadosConsumoInsumo
{
    public function __construct(
        public int|string $insumoId,
        public string $nome,
        public string $unidade,
        public string $inicialQuantidade,
        public string $inicialValor,
        public string $comprasQuantidade,
        public string $comprasValor,
        public string $finalQuantidade,
        public string $finalValor,
        public bool $contadoNoInicial = true,
        public bool $contadoNoFinal = true,
    ) {}
}
