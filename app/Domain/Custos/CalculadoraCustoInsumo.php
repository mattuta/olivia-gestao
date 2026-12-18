<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;
use LogicException;

final class CalculadoraCustoInsumo
{
    public const ESCALA_CUSTO = 6;

    public const ESCALA_PRECO = 2;

    /**
     * Calcula o item de compra: N embalagens × conteúdo base → custo por unidade base.
     * $conteudoBase é a cópia do conteúdo da embalagem no momento da compra.
     */
    public static function calcularItem(
        BigNumber|int|string $qtdEmbalagens,
        BigNumber|int|string|null $conteudoBase,
        BigNumber|int|string $preco,
        bool $precoPorEmbalagem = false,
    ): ResultadoItemCompra {
        $qtdEmbalagens = BigDecimal::of($qtdEmbalagens);

        if (! $qtdEmbalagens->isPositive()) {
            throw CalculoInvalido::quantidadeInvalida();
        }

        if ($conteudoBase === null || ! BigDecimal::of($conteudoBase)->isPositive()) {
            throw CalculoInvalido::embalagemSemConteudo();
        }

        $preco = BigDecimal::of($preco);

        if ($preco->isNegative()) {
            throw CalculoInvalido::precoInvalido();
        }

        $conteudoBase = BigDecimal::of($conteudoBase);
        $quantidadeTotal = $qtdEmbalagens->multipliedBy($conteudoBase);
        $precoTotal = self::precoTotal($qtdEmbalagens, $preco, $precoPorEmbalagem);

        return new ResultadoItemCompra(
            conteudoBaseSnapshot: $conteudoBase,
            quantidadeTotalBase: $quantidadeTotal,
            precoTotal: $precoTotal,
            custoUnitarioBase: $precoTotal->dividedBy($quantidadeTotal, self::ESCALA_CUSTO, RoundingMode::HalfUp),
        );
    }

    /** O formulário aceita preço total ou por embalagem; grava sempre o total. */
    public static function precoTotal(
        BigNumber|int|string $qtdEmbalagens,
        BigNumber|int|string $preco,
        bool $precoPorEmbalagem,
    ): BigDecimal {
        $preco = BigDecimal::of($preco);

        return ($precoPorEmbalagem ? $preco->multipliedBy($qtdEmbalagens) : $preco)
            ->toScale(self::ESCALA_PRECO, RoundingMode::HalfUp);
    }

    /**
     * Custo projetado de um insumo ainda não comprado: preço estimado de uma embalagem ÷ conteúdo base.
     */
    public static function custoProjetado(BigNumber|int|string $preco, BigNumber|int|string|null $conteudoBase): BigDecimal
    {
        return self::calcularItem(1, $conteudoBase, $preco)->custoUnitarioBase;
    }

    /**
     * Sem compra, o custo projetado (se houver) entra no lugar do "custo incompleto"; com compra, ele é ignorado.
     */
    public static function comProjecao(CustoInsumo $custo, BigNumber|int|string|null $custoProjetado): CustoInsumo
    {
        if (! $custo->incompleto || $custoProjetado === null) {
            return $custo;
        }

        return new CustoInsumo(BigDecimal::of($custoProjetado), false, true);
    }

    /**
     * Custo vigente do insumo a partir das compras registradas, segundo a política.
     * Última compra: maior data, desempate pelo maior id; itens da mesma compra são somados.
     *
     * @param  iterable<CompraRegistrada>  $compras
     */
    public static function custoVigente(iterable $compras, PoliticaCusto $politica = PoliticaCusto::UltimaCompra): CustoInsumo
    {
        if ($politica === PoliticaCusto::MediaPonderada) {
            throw new LogicException('A média ponderada é calculada pelos eventos de estoque (CalculadoraEstoque).');
        }

        $ultima = null;
        $itens = [];

        foreach ($compras as $compra) {
            $chave = [$compra->data, $compra->compraId];

            if ($ultima === null || $chave > $ultima) {
                $ultima = $chave;
                $itens = [];
            }

            if ($chave === $ultima) {
                $itens[] = $compra;
            }
        }

        if ($itens === []) {
            return CustoInsumo::incompleto();
        }

        $precoTotal = BigDecimal::sum(...array_map(fn (CompraRegistrada $item) => $item->precoTotal, $itens));
        $quantidadeTotal = BigDecimal::sum(...array_map(fn (CompraRegistrada $item) => $item->quantidadeTotalBase, $itens));

        if (! $quantidadeTotal->isPositive()) {
            return CustoInsumo::incompleto();
        }

        return new CustoInsumo(
            $precoTotal->dividedBy($quantidadeTotal, self::ESCALA_CUSTO, RoundingMode::HalfUp),
            false,
        );
    }
}
