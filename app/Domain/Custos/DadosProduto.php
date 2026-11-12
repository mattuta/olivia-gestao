<?php

namespace App\Domain\Custos;

/**
 * Ficha de venda. Rendimento > 1 quando a ficha é feita por lote (1 assadeira = 12 fatias).
 */
final readonly class DadosProduto
{
    /**
     * @param  list<DadosComponente>  $componentes
     * @param  list<DadosCustoAdicional>  $custosAdicionais
     */
    public function __construct(
        public int|string $id,
        public string $nome,
        public string $rendimento,
        public string $precoVenda,
        public string $cmvAlvo,
        public array $componentes,
        public array $custosAdicionais = [],
    ) {}
}
