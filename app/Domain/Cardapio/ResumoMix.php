<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculadoraFicha;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Mix estimado de um dia (seção ou rascunho inteiro), como o CMV geral (seção 7.1), com as quantidades planejadas:
 * CMV ponderado = Σ custo × qtd ÷ Σ preço × qtd; MC = faturamento − custo − faturamento × variáveis (taxa média + perdas + outros).
 */
final readonly class ResumoMix
{
    public function __construct(
        public BigDecimal $quantidade,
        public BigDecimal $faturamento,
        public BigDecimal $custo,
        public ?BigDecimal $cmv,
        public BigDecimal $margemContribuicao,
        public ?BigDecimal $mcPercentual,
        public int $foraDoMix,
    ) {}

    /** @param  list<LinhaPlanejada>  $linhas */
    public static function de(array $linhas, string $variaveis = '0'): self
    {
        $quantidade = $faturamento = $custo = BigDecimal::zero();
        $fora = 0;

        foreach ($linhas as $linha) {
            if ($linha->quantidadeDia === null) {
                continue;
            }

            if ($linha->foraDoMix()) {
                $fora++;

                continue;
            }

            $quantidade = $quantidade->plus($linha->quantidadeDia);
            $faturamento = $faturamento->plus($linha->preco->multipliedBy($linha->quantidadeDia));
            $custo = $custo->plus(BigDecimal::of($linha->item->custoUnitario)->multipliedBy($linha->quantidadeDia));
        }

        $mc = $faturamento->minus($custo)->minus($faturamento->multipliedBy($variaveis))
            ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);

        return new self(
            quantidade: $quantidade,
            faturamento: $faturamento->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
            custo: $custo->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
            cmv: self::razao($custo, $faturamento),
            margemContribuicao: $mc,
            mcPercentual: self::razao($mc, $faturamento),
            foraDoMix: $fora,
        );
    }

    public function vazio(): bool
    {
        return ! $this->faturamento->isPositive();
    }

    private static function razao(BigDecimal $parte, BigDecimal $todo): ?BigDecimal
    {
        return $todo->isPositive() ? $parte->dividedBy($todo, CalculadoraFicha::ESCALA_RAZAO, RoundingMode::HalfUp) : null;
    }
}
