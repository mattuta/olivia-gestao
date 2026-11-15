<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\StatusCmv;
use Brick\Math\BigDecimal;

/**
 * Rascunho do cardápio calculado e comparado com o cardápio atual (produtos ativos).
 */
final readonly class ResultadoPlanejamento
{
    /**
     * @param  list<SecaoPlanejada>  $secoes
     * @param  array<int|string, string>  $saem  produtos ativos hoje fora do rascunho (id => nome)
     */
    public function __construct(
        public array $secoes,
        public ?BigDecimal $cmvMedio,
        public ?BigDecimal $cmvMedioAtual,
        public array $saem,
        public ResumoMix $mix,
    ) {}

    /** @return list<LinhaPlanejada> */
    public function linhas(): array
    {
        return array_merge(...array_map(fn (SecaoPlanejada $secao) => $secao->linhas, $this->secoes));
    }

    /** @return list<LinhaPlanejada> produtos com ficha (sem as ideias) */
    public function produtos(): array
    {
        return array_values(array_filter($this->linhas(), fn (LinhaPlanejada $linha) => ! $linha->item->ideia));
    }

    /** @return list<LinhaPlanejada> */
    public function ideias(): array
    {
        return array_values(array_filter($this->linhas(), fn (LinhaPlanejada $linha) => $linha->item->ideia));
    }

    /** @return list<LinhaPlanejada> */
    public function entram(): array
    {
        return array_values(array_filter($this->linhas(), fn (LinhaPlanejada $linha) => $linha->entra()));
    }

    /** @return list<LinhaPlanejada> */
    public function precosAlterados(): array
    {
        return array_values(array_filter($this->linhas(), fn (LinhaPlanejada $linha) => $linha->mudaPreco));
    }

    public function acimaDoAlvo(): int
    {
        return array_sum(array_map(fn (SecaoPlanejada $secao) => $secao->acimaDoAlvo(), $this->secoes));
    }

    public function semPreco(): int
    {
        return count(array_filter($this->linhas(), fn (LinhaPlanejada $linha) => $linha->status === StatusCmv::SemPreco));
    }
}
