<?php

namespace App\Domain\Indices;

final readonly class DadosSobra
{
    /**
     * @param  string  $custoUnitario  custo do produto (ficha) por unidade
     */
    public function __construct(
        public string $produto,
        public string $sobra,
        public string $custoUnitario,
        public DestinoSobra $destino,
    ) {}
}
