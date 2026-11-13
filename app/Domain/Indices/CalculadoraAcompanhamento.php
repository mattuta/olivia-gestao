<?php

namespace App\Domain\Indices;

use App\Domain\Custos\CalculadoraCustoInsumo;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Acompanhamento pelo fechamento do dia (seção 3 de docs/06-indices-e-projecoes.md).
 */
final class CalculadoraAcompanhamento
{
    /**
     * Entram no acumulado os dias abertos já passados (sem fechamento = zero) e os dias com fechamento até hoje.
     * Hoje só entra depois de lançado.
     *
     * @param  list<array{data: DateTimeInterface, meta: ?BigDecimal}>  $metasPorDia  dias abertos do mês
     * @param  iterable<DadosFechamento>  $fechamentos  do mesmo mês
     */
    public static function doMes(array $metasPorDia, iterable $fechamentos, DateTimeInterface $hoje): ResultadoAcompanhamento
    {
        $hoje = $hoje->format('Y-m-d');
        $porData = [];

        foreach ($fechamentos as $fechamento) {
            $porData[$fechamento->data->format('Y-m-d')] = $fechamento;
        }

        $dias = [];

        foreach ($metasPorDia as $dia) {
            $dias[$dia['data']->format('Y-m-d')] = ['aberto' => true, 'meta' => $dia['meta']];
        }

        foreach (array_keys($porData) as $data) {
            $dias[$data] ??= ['aberto' => false, 'meta' => null];
        }

        ksort($dias);

        $linhas = [];
        $metaAcumulada = BigDecimal::zero();
        $realizadoAcumulado = BigDecimal::zero();
        $metaMes = BigDecimal::zero();
        $diasConsiderados = 0;
        $semFechamento = [];

        foreach ($dias as $data => $dia) {
            $fechamento = $porData[$data] ?? null;
            $realizado = $fechamento ? BigDecimal::of($fechamento->faturamento) : null;
            $passado = $data <= $hoje && ($fechamento !== null || $data < $hoje);
            $metaMes = $metaMes->plus($dia['meta'] ?? 0);

            if ($passado) {
                $diasConsiderados++;
                $metaAcumulada = $metaAcumulada->plus($dia['meta'] ?? 0);
                $realizadoAcumulado = $realizadoAcumulado->plus($realizado ?? 0);

                if ($fechamento === null) {
                    $semFechamento[] = $data;
                }
            }

            $linhas[] = new LinhaDia(
                data: new DateTimeImmutable($data),
                aberto: $dia['aberto'],
                passado: $passado,
                meta: $dia['meta'],
                realizado: $realizado,
                atingimento: $realizado !== null && $dia['meta']?->isPositive() ? self::razao($realizado, $dia['meta']) : null,
                metaAcumulada: $metaAcumulada,
                realizadoAcumulado: $realizadoAcumulado,
            );
        }

        $comVendas = array_filter($porData, fn (DadosFechamento $f) => $f->numVendas !== null && $f->numVendas > 0);
        $comHoras = array_filter($porData, fn (DadosFechamento $f) => $f->horasAbertas !== null && BigDecimal::of($f->horasAbertas)->isPositive());
        $vendas = array_sum(array_map(fn (DadosFechamento $f) => $f->numVendas, $comVendas));
        $horas = BigDecimal::sum('0', ...array_map(fn (DadosFechamento $f) => $f->horasAbertas, $comHoras));
        $diasAbertosMes = count($metasPorDia);

        return new ResultadoAcompanhamento(
            linhas: $linhas,
            realizado: $realizadoAcumulado,
            metaMes: $metaMes,
            metaAteHoje: $metaAcumulada,
            atingimentoAcumulado: $metaAcumulada->isPositive() ? self::razao($realizadoAcumulado, $metaAcumulada) : null,
            diasConsiderados: $diasConsiderados,
            diasSemFechamento: $semFechamento,
            projecao: CalculadoraIndices::projecaoFechamento($realizadoAcumulado, $diasConsiderados, $diasAbertosMes),
            ticketMedio: $vendas > 0 ? self::razao(self::somaFaturamento($comVendas), BigDecimal::of($vendas)) : null,
            faturamentoPorHora: $horas->isPositive() ? self::razao(self::somaFaturamento($comHoras), $horas) : null,
        );
    }

    /**
     * perda_real_pct = Σ (sobras descartadas × custo unitário) ÷ faturamento.
     * Consumo de funcionário fica à parte (custo, mas não desperdício); reaproveitado não é perda.
     *
     * @param  iterable<DadosSobra>  $sobras
     */
    public static function perda(iterable $sobras, BigDecimal|string $faturamento): ResultadoPerda
    {
        $descartado = BigDecimal::zero()->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO);
        $consumo = $descartado;

        foreach ($sobras as $sobra) {
            $custo = BigDecimal::of($sobra->sobra)->multipliedBy($sobra->custoUnitario)
                ->toScale(CalculadoraCustoInsumo::ESCALA_CUSTO, RoundingMode::HalfUp);

            match ($sobra->destino) {
                DestinoSobra::Descarte => $descartado = $descartado->plus($custo),
                DestinoSobra::Consumo => $consumo = $consumo->plus($custo),
                DestinoSobra::Reaproveitado => null,
            };
        }

        $faturamento = BigDecimal::of($faturamento);

        return new ResultadoPerda(
            custoDescartado: $descartado,
            custoConsumo: $consumo,
            percentual: $faturamento->isPositive() ? self::razao($descartado, $faturamento) : null,
        );
    }

    /**
     * Peso de cada dia da semana = média do faturamento naquele dia ÷ média das médias dos dias com dados.
     * Só a proporção entre os pesos importa para a meta diária.
     *
     * @param  iterable<DadosFechamento>  $fechamentos
     * @return array<int, string> dia da semana (0 = domingo) => peso com 2 casas
     */
    public static function pesosPorMedia(iterable $fechamentos): array
    {
        $grupos = [];

        foreach ($fechamentos as $fechamento) {
            $grupos[(int) $fechamento->data->format('w')][] = $fechamento->faturamento;
        }

        if ($grupos === []) {
            return [];
        }

        $medias = array_map(
            fn (array $valores) => BigDecimal::sum(...$valores)->dividedBy(count($valores), CalculadoraIndices::ESCALA, RoundingMode::HalfUp),
            $grupos,
        );
        $mediaGeral = BigDecimal::sum(...$medias)->dividedBy(count($medias), CalculadoraIndices::ESCALA, RoundingMode::HalfUp);

        if (! $mediaGeral->isPositive()) {
            return [];
        }

        ksort($medias);

        return array_map(fn (BigDecimal $media) => (string) $media->dividedBy($mediaGeral, 2, RoundingMode::HalfUp), $medias);
    }

    /**
     * Comparativo por dia da semana: quanto cada dia vende em média e se a margem dele cobre o custo de abrir a porta.
     *
     * @param  iterable<DadosFechamento>  $fechamentos
     * @param  array<string, ?BigDecimal>  $metas  'Y-m-d' => meta do dia
     * @param  BigDecimal|string|null  $custoFixoPorDia  custos fixos do mês ÷ dias abertos
     * @return list<LinhaDiaSemana> de segunda a domingo, só os dias com fechamento
     */
    public static function porDiaDaSemana(iterable $fechamentos, array $metas, BigDecimal|string $mc, BigDecimal|string|null $custoFixoPorDia): array
    {
        $grupos = [];

        foreach ($fechamentos as $fechamento) {
            $grupos[(int) $fechamento->data->format('w')][] = $fechamento;
        }

        uksort($grupos, fn (int $a, int $b) => (($a + 6) % 7) <=> (($b + 6) % 7));
        $linhas = [];

        foreach ($grupos as $dia => $doDia) {
            $faturamento = self::somaFaturamento($doDia);
            $media = $faturamento->dividedBy(count($doDia), CalculadoraIndices::ESCALA, RoundingMode::HalfUp);
            $comVendas = array_filter($doDia, fn (DadosFechamento $f) => $f->numVendas !== null && $f->numVendas > 0);
            $vendas = array_sum(array_map(fn (DadosFechamento $f) => $f->numVendas, $comVendas));
            $comMeta = array_filter($doDia, fn (DadosFechamento $f) => ($metas[$f->data->format('Y-m-d')] ?? null)?->isPositive());
            $somaMetas = BigDecimal::sum('0', ...array_map(fn (DadosFechamento $f) => $metas[$f->data->format('Y-m-d')], $comMeta));
            $margem = $media->multipliedBy($mc);

            $linhas[] = new LinhaDiaSemana(
                diaSemana: $dia,
                dias: count($doDia),
                faturamentoMedio: $media,
                atendimentosMedio: $comVendas ? BigDecimal::of($vendas)->dividedBy(count($comVendas), CalculadoraIndices::ESCALA, RoundingMode::HalfUp) : null,
                ticketMedio: $vendas > 0 ? self::razao(self::somaFaturamento($comVendas), BigDecimal::of($vendas)) : null,
                atingimento: $somaMetas->isPositive() ? self::razao(self::somaFaturamento($comMeta), $somaMetas) : null,
                margemContribuicao: $margem,
                resultado: $custoFixoPorDia === null ? null : $margem->minus($custoFixoPorDia),
            );
        }

        return $linhas;
    }

    /** @param  array<DadosFechamento>  $fechamentos */
    private static function somaFaturamento(array $fechamentos): BigDecimal
    {
        return BigDecimal::sum('0', ...array_map(fn (DadosFechamento $f) => $f->faturamento, $fechamentos));
    }

    private static function razao(BigDecimal $parte, BigDecimal $todo): BigDecimal
    {
        return $parte->dividedBy($todo, CalculadoraIndices::ESCALA, RoundingMode::HalfUp);
    }
}
