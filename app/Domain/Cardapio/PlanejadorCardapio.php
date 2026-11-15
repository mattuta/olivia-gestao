<?php

namespace App\Domain\Cardapio;

use App\Domain\Custos\CalculadoraCmvGeral;
use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\StatusCmv;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Planejamento do cardápio (rascunho): cada produto com o preço que vai valer, seções e comparação com o atual.
 * Mesmas fórmulas da ficha de venda (seção 6), trocando o preço de venda pelo planejado.
 * Ideia (sem ficha) usa o custo estimado; sem ele, fica "custo a definir" (sem CMV, fora das médias e do mix).
 * Mix estimado: ResumoMix por seção e no total (CMV ponderado pelas quantidades por dia).
 */
final class PlanejadorCardapio
{
    /**
     * @param  array<string, list<ItemPlanejado>>  $secoes  nome da seção => itens, na ordem do cardápio
     * @param  array<int|string, string>  $ativosHoje  produtos ativos hoje (id => nome)
     * @param  iterable<?string>  $cmvsAtuais  CMV % dos produtos ativos hoje (média do cardápio atual)
     * @param  string  $taxasVenda  taxas na margem de cada item (como na ficha)
     * @param  string  $variaveisMix  taxa média + perdas + outros variáveis, na margem do mix (como nas metas)
     */
    public static function calcular(array $secoes, array $ativosHoje, iterable $cmvsAtuais, string $taxasVenda = '0', string $variaveisMix = '0'): ResultadoPlanejamento
    {
        $vistos = [];
        $resultado = [];

        foreach ($secoes as $nome => $itens) {
            $linhas = [];

            foreach ($itens as $item) {
                if (isset($vistos[$item->produtoId])) {
                    throw CalculoInvalido::produtoRepetidoNoCardapio($item->nome);
                }

                $vistos[$item->produtoId] = true;
                $linhas[] = self::linha($item, $taxasVenda);
            }

            $precos = array_values(array_filter(array_map(fn (LinhaPlanejada $linha) => $linha->preco, $linhas)));

            $resultado[] = new SecaoPlanejada(
                nome: (string) $nome,
                linhas: $linhas,
                cmvMedio: self::media($linhas),
                precoMinimo: $precos === [] ? null : BigDecimal::min(...$precos),
                precoMaximo: $precos === [] ? null : BigDecimal::max(...$precos),
                mix: ResumoMix::de($linhas, $variaveisMix),
            );
        }

        $todas = array_merge(...array_map(fn (SecaoPlanejada $secao) => $secao->linhas, $resultado));

        return new ResultadoPlanejamento(
            secoes: $resultado,
            cmvMedio: self::media($todas),
            cmvMedioAtual: CalculadoraCmvGeral::mediaCardapio($cmvsAtuais),
            saem: array_diff_key($ativosHoje, $vistos),
            mix: ResumoMix::de($todas, $variaveisMix),
        );
    }

    public static function linha(ItemPlanejado $item, string $taxasVenda = '0'): LinhaPlanejada
    {
        $precoPlanejado = $item->precoPlanejado === null ? null : BigDecimal::of($item->precoPlanejado);

        if ($precoPlanejado?->isNegative()) {
            throw CalculoInvalido::precoInvalido();
        }

        $preco = $precoPlanejado ?? ($item->precoAtual === null ? null : BigDecimal::of($item->precoAtual));
        $preco = $preco?->isPositive() ? $preco : null;
        $quantidade = $item->quantidadeDia === null ? null : BigDecimal::of($item->quantidadeDia);

        if ($quantidade?->isNegative()) {
            throw CalculoInvalido::valorNegativoNoCardapio($item->nome);
        }

        $quantidade = $quantidade?->isPositive() ? $quantidade : null;
        $mudaPreco = ! $item->ideia && $precoPlanejado !== null
            && ($item->precoAtual === null || ! $precoPlanejado->isEqualTo($item->precoAtual));

        if ($item->custoUnitario === null) {
            return new LinhaPlanejada($item, $preco, null, null, null, null, $mudaPreco, $quantidade);
        }

        $custo = BigDecimal::of($item->custoUnitario);

        if ($custo->isNegative()) {
            throw CalculoInvalido::valorNegativoNoCardapio($item->nome);
        }

        $alvo = BigDecimal::of($item->cmvAlvo);
        $cmv = $preco === null ? null : $custo->dividedBy($preco, CalculadoraFicha::ESCALA_RAZAO, RoundingMode::HalfUp);

        return new LinhaPlanejada(
            item: $item,
            preco: $preco,
            cmvPercentual: $cmv,
            precoSugerido: $alvo->isPositive()
                ? $custo->dividedBy($alvo, CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp)
                : null,
            margemContribuicao: $preco?->minus($custo)->minus($preco->multipliedBy($taxasVenda))
                ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp),
            status: match (true) {
                $cmv === null => StatusCmv::SemPreco,
                $cmv->isLessThanOrEqualTo($alvo) => StatusCmv::Ok,
                default => StatusCmv::AcimaDoAlvo,
            },
            mudaPreco: $mudaPreco,
            quantidadeDia: $quantidade,
        );
    }

    /** Mix do dia levado à meta do dia e ao mês (null sem faturamento no mix). */
    public static function projetar(ResumoMix $mix, ?string $metaDia, int $diasAbertos, string $custosFixos): ?ProjecaoMix
    {
        return $mix->vazio() ? null : ProjecaoMix::de($mix, $metaDia, $diasAbertos, $custosFixos);
    }

    /** @param  list<LinhaPlanejada>  $linhas */
    private static function media(array $linhas): ?BigDecimal
    {
        return CalculadoraCmvGeral::mediaCardapio(array_map(fn (LinhaPlanejada $linha) => $linha->cmvPercentual === null ? null : (string) $linha->cmvPercentual, $linhas));
    }
}
