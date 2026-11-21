<?php

namespace App\Domain\Compras;

use DateTimeImmutable;

final readonly class CupomFiscal
{
    /**
     * @param  list<ItemCupom>  $itens
     * @param  string  $valorAPagar  total da nota (vNF): itens − descontos + acréscimos, 2 casas
     */
    public function __construct(
        public ChaveAcesso $chave,
        public string $emitente,
        public ?DateTimeImmutable $emissao,
        public array $itens,
        public string $valorAPagar,
    ) {}
}
