<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\StatusCmv;
use Brick\Math\BigDecimal;

/**
 * Seção do rascunho (Bebidas quentes, Salgados…) com o resumo dos itens.
 * CMV médio = média simples dos CMV % (como o CMV do cardápio, seção 7.2), não ponderada.
 */
final readonly class SecaoPlanejada
{
    /**
     * @param  list<LinhaPlanejada>  $linhas
     */
    public function __construct(
        public string $nome,
        public array $linhas,
        public ?BigDecimal $cmvMedio,
        public ?BigDecimal $precoMinimo,
        public ?BigDecimal $precoMaximo,
        public ResumoMix $mix,
    ) {}

    public function acimaDoAlvo(): int
    {
        return count(array_filter($this->linhas, fn (LinhaPlanejada $linha) => $linha->status === StatusCmv::AcimaDoAlvo));
    }
}
