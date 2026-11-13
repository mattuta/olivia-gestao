<?php

namespace App\Domain\Custos;

final readonly class LeituraVendasCsv
{
    /**
     * @param  list<LinhaVendaCsv>  $linhas
     * @param  list<string>  $erros
     */
    public function __construct(
        public array $linhas,
        public array $erros,
    ) {}
}
