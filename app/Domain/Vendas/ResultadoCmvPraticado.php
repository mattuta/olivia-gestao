<?php

namespace App\Domain\Vendas;

final readonly class ResultadoCmvPraticado
{
    /**
     * @param  list<LinhaCmvPraticado>  $linhas  por produto/combo, do maior faturamento para o menor
     * @param  list<string>  $semCusto  itens vendidos com custo incompleto (entram como R$ 0)
     */
    public function __construct(
        public LinhaCmvPraticado $total,
        public array $linhas,
        public array $semCusto,
    ) {}
}
