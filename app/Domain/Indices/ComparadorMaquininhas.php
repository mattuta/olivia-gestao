<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Quanto cada maquininha custaria por mês com o volume de cada modalidade (seção 8 de docs/06-indices-e-projecoes.md).
 */
final class ComparadorMaquininhas
{
    /**
     * @param  list<DadosMaquininha>  $maquininhas
     * @param  array<string, string>  $volumes  modalidade → R$ por mês (as de fora da maquininha são ignoradas)
     * @return list<ResultadoMaquininha> da mais barata para a mais cara
     */
    public static function comparar(array $maquininhas, array $volumes): array
    {
        $volumes = self::volumes($volumes);
        $volumeTotal = array_reduce($volumes, fn (BigDecimal $soma, BigDecimal $v) => $soma->plus($v), BigDecimal::zero());

        $calculadas = array_map(fn (DadosMaquininha $m) => self::calcular($m, $volumes, $volumeTotal), $maquininhas);
        usort($calculadas, fn (array $a, array $b) => $a['custoMes']->compareTo($b['custoMes']) ?: strcmp($a['dados']->nome, $b['dados']->nome));

        $atual = array_values(array_filter($calculadas, fn (array $c) => $c['dados']->atual))[0] ?? null;
        $melhor = $calculadas[0] ?? null;

        return array_map(function (array $c) use ($atual, $melhor, $volumeTotal) {
            [$virada, $acima] = $melhor === null || $c['dados'] === $melhor['dados'] || $volumeTotal->isZero()
                ? [null, false]
                : self::virada($c, $melhor, $volumeTotal);

            return new ResultadoMaquininha(
                maquininha: $c['dados'],
                custoPorModalidade: $c['porModalidade'],
                custoTaxas: $c['custoTaxas'],
                custoFixo: $c['custoFixo'],
                custoMes: $c['custoMes'],
                taxaEfetiva: $volumeTotal->isZero() ? null : $c['custoMes']->dividedBy($volumeTotal, 10, RoundingMode::HalfUp),
                diferencaAtual: $atual === null ? null : $c['custoMes']->minus($atual['custoMes']),
                virada: $virada,
                compensaAcima: $acima,
            );
        }, $calculadas);
    }

    /** Preço da máquina diluído + mensalidade (6 casas). */
    public static function custoFixo(DadosMaquininha $maquininha): BigDecimal
    {
        $preco = BigDecimal::of($maquininha->precoMaquina);
        $mensalidade = BigDecimal::of($maquininha->mensalidade);

        if ($preco->isNegative() || $mensalidade->isNegative()) {
            throw new InvalidArgumentException("Mensalidade e preço da máquina não podem ser negativos ({$maquininha->nome}).");
        }

        if ($preco->isZero()) {
            return $mensalidade->toScale(6);
        }

        if (($maquininha->mesesDiluir ?? 0) < 1) {
            throw new InvalidArgumentException("Informe em quantos meses o preço da máquina é diluído ({$maquininha->nome}).");
        }

        return $mensalidade->plus($preco->dividedBy($maquininha->mesesDiluir, 6, RoundingMode::HalfUp))->toScale(6);
    }

    /**
     * @param  array<string, BigDecimal>  $volumes
     * @return array{dados: DadosMaquininha, porModalidade: array<string, BigDecimal>, custoTaxas: BigDecimal, custoFixo: BigDecimal, custoMes: BigDecimal}
     */
    private static function calcular(DadosMaquininha $maquininha, array $volumes, BigDecimal $volumeTotal): array
    {
        $porModalidade = [];
        $custoTaxas = BigDecimal::zero();

        foreach ($volumes as $modalidade => $volume) {
            $taxa = BigDecimal::of($maquininha->taxas[$modalidade] ?? '0');
            if ($taxa->isNegative()) {
                throw new InvalidArgumentException("Taxa negativa em {$maquininha->nome}.");
            }

            $porModalidade[$modalidade] = $volume->multipliedBy($taxa)->toScale(6, RoundingMode::HalfUp);
            $custoTaxas = $custoTaxas->plus($porModalidade[$modalidade]);
        }

        $custoFixo = self::custoFixo($maquininha);

        return [
            'dados' => $maquininha,
            'porModalidade' => $porModalidade,
            'custoTaxas' => $custoTaxas,
            'custoFixo' => $custoFixo,
            'custoMes' => $custoTaxas->plus($custoFixo),
        ];
    }

    /**
     * Volume em que as duas empatam, mantendo a mesma divisão entre as modalidades:
     * virada = (fixo_m − fixo_melhor) ÷ (variável_melhor − variável_m), com variável = custo das taxas ÷ volume.
     *
     * @return array{0: ?BigDecimal, 1: bool}
     */
    private static function virada(array $maquininha, array $melhor, BigDecimal $volumeTotal): array
    {
        $variavel = $maquininha['custoTaxas']->dividedBy($volumeTotal, 10, RoundingMode::HalfUp);
        $variavelMelhor = $melhor['custoTaxas']->dividedBy($volumeTotal, 10, RoundingMode::HalfUp);
        $diferencaVariavel = $variavelMelhor->minus($variavel);

        if ($diferencaVariavel->isZero()) {
            return [null, false];
        }

        $virada = $maquininha['custoFixo']->minus($melhor['custoFixo'])->dividedBy($diferencaVariavel, 2, RoundingMode::HalfUp);

        return $virada->isPositive() ? [$virada, $diferencaVariavel->isPositive()] : [null, false];
    }

    /**
     * @param  array<string, string>  $volumes
     * @return array<string, BigDecimal>
     */
    private static function volumes(array $volumes): array
    {
        $resultado = [];

        foreach (ModalidadePagamento::daMaquininha() as $modalidade) {
            $valor = trim((string) ($volumes[$modalidade->value] ?? ''));
            $volume = BigDecimal::of($valor === '' ? '0' : $valor);

            if ($volume->isNegative()) {
                throw new InvalidArgumentException('O volume de '.mb_strtolower($modalidade->rotulo()).' não pode ser negativo.');
            }

            $resultado[$modalidade->value] = $volume;
        }

        return $resultado;
    }
}
