<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Índices, metas e projeções (seção 2 de docs/06-indices-e-projecoes.md).
 * Tudo em BigDecimal; arredonda só na exibição.
 */
final class CalculadoraIndices
{
    /** Escala das divisões (frações e R$). */
    public const ESCALA = 10;

    /**
     * custos_fixos_mes = Σ contas vigentes no mês (mensal + anual ÷ 12) + Σ depreciação.
     * Conta vigente em qualquer dia do mês entra com o valor cheio. Eventuais ficam à parte.
     *
     * @param  iterable<DadosContaFixa>  $contas
     * @param  iterable<DadosEquipamento>  $equipamentos
     * @param  iterable<LinhaCustoFixo>  $outras  já calculadas fora (equipe, fase 21d)
     */
    public static function custosFixos(iterable $contas, iterable $equipamentos, int $ano, int $mes, iterable $outras = []): ResultadoCustosFixos
    {
        $inicioMes = new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes));
        $fimMes = $inicioMes->modify('last day of this month');
        $linhas = [];
        $eventuais = BigDecimal::zero();

        foreach ($contas as $conta) {
            if (! self::vigente($conta, $inicioMes, $fimMes)) {
                continue;
            }

            if ($conta->recorrencia === Recorrencia::Eventual) {
                $eventuais = $eventuais->plus($conta->valor);

                continue;
            }

            $valor = $conta->recorrencia === Recorrencia::Anual
                ? BigDecimal::of($conta->valor)->dividedBy(12, self::ESCALA, RoundingMode::HalfUp)
                : BigDecimal::of($conta->valor);

            $linhas[] = new LinhaCustoFixo($conta->nome, $conta->categoria, $valor, 'conta');
        }

        $depreciacao = BigDecimal::zero();

        foreach ($equipamentos as $equipamento) {
            $valor = self::depreciacaoNoMes($equipamento, $ano, $mes);

            if ($valor !== null) {
                $linhas[] = new LinhaCustoFixo($equipamento->nome, 'Depreciação', $valor, 'depreciacao');
                $depreciacao = $depreciacao->plus($valor);
            }
        }

        foreach ($outras as $linha) {
            $linhas[] = $linha;
        }

        return new ResultadoCustosFixos(
            linhas: $linhas,
            total: BigDecimal::sum('0', ...array_map(fn (LinhaCustoFixo $linha) => $linha->valorMensal, $linhas)),
            depreciacao: $depreciacao,
            eventuais: $eventuais,
        );
    }

    /**
     * depreciacao_mensal = valor_compra ÷ vida_util_meses, do mês da aquisição até o fim da vida útil.
     * Null fora desse intervalo ou se o equipamento não entra no ponto de equilíbrio.
     */
    public static function depreciacaoNoMes(DadosEquipamento $equipamento, int $ano, int $mes): ?BigDecimal
    {
        if (! $equipamento->entraNoPe || $equipamento->vidaUtilMeses < 1) {
            return null;
        }

        $numero = Calendario::numeroDoMes($equipamento->dataAquisicao, $ano, $mes);

        if ($numero === null || $numero > $equipamento->vidaUtilMeses) {
            return null;
        }

        return BigDecimal::of($equipamento->valorCompra)->dividedBy($equipamento->vidaUtilMeses, self::ESCALA, RoundingMode::HalfUp);
    }

    /**
     * taxa_media = Σ (participação × taxa).
     *
     * @param  iterable<DadosMeioPagamento>  $meios
     */
    public static function taxaMedia(iterable $meios): BigDecimal
    {
        $total = BigDecimal::zero();

        foreach ($meios as $meio) {
            $total = $total->plus(BigDecimal::of($meio->participacao)->multipliedBy($meio->taxa));
        }

        return $total;
    }

    /**
     * Deve dar 1 (100%); a tela avisa quando não dá.
     *
     * @param  iterable<DadosMeioPagamento>  $meios
     */
    public static function somaParticipacoes(iterable $meios): BigDecimal
    {
        $total = BigDecimal::zero();

        foreach ($meios as $meio) {
            $total = $total->plus($meio->participacao);
        }

        return $total;
    }

    /**
     * participacao_real = valor recebido pelo meio ÷ Σ valor recebido (4 casas, HALF_UP).
     * A sobra do arredondamento vai para o meio de maior valor (o primeiro, se empatar), para somar 1.
     * Sem valor recebido → [] (nada a sugerir).
     *
     * @template TChave of array-key
     *
     * @param  array<TChave, BigDecimal|string>  $valores  valor recebido por meio
     * @return array<TChave, BigDecimal>
     */
    public static function participacoesReais(array $valores): array
    {
        $valores = array_map(fn ($valor) => BigDecimal::of($valor), $valores);
        $total = BigDecimal::sum('0', ...array_values($valores));

        if (! $total->isPositive()) {
            return [];
        }

        $participacoes = array_map(fn (BigDecimal $valor) => $valor->dividedBy($total, 4, RoundingMode::HalfUp), $valores);
        $maior = array_key_first($valores);

        foreach ($valores as $chave => $valor) {
            if ($valor->isGreaterThan($valores[$maior])) {
                $maior = $chave;
            }
        }

        $participacoes[$maior] = $participacoes[$maior]->plus(BigDecimal::one()->minus(BigDecimal::sum('0', ...array_values($participacoes))));

        return $participacoes;
    }

    public static function calcular(ParametrosIndices $p): ResultadoIndices
    {
        $fixos = BigDecimal::of($p->custosFixos);
        $variaveis = BigDecimal::sum($p->cmv, $p->taxaMedia, $p->perdas, $p->outrosVariaveis);
        $mc = BigDecimal::one()->minus($variaveis);
        $possivel = $mc->isPositive();

        $pe = $possivel ? $fixos->dividedBy($mc, self::ESCALA, RoundingMode::HalfUp) : null;
        $metaMes = $possivel ? $fixos->plus($p->lucroDesejado)->dividedBy($mc, self::ESCALA, RoundingMode::HalfUp) : null;
        $temDias = $p->diasAbertos > 0;
        $metaDia = $metaMes !== null && $temDias ? $metaMes->dividedBy($p->diasAbertos, self::ESCALA, RoundingMode::HalfUp) : null;
        $temTicket = $p->ticketMedio !== null && BigDecimal::of($p->ticketMedio)->isPositive();

        return new ResultadoIndices(
            custosFixos: $fixos,
            variaveis: $variaveis,
            mc: $mc,
            possivel: $possivel,
            pontoEquilibrio: $pe,
            metaMes: $metaMes,
            metaDia: $metaDia,
            pontoEquilibrioDia: $pe !== null && $temDias ? $pe->dividedBy($p->diasAbertos, self::ESCALA, RoundingMode::HalfUp) : null,
            clientesDia: $metaDia !== null && $temTicket
                ? $metaDia->dividedBy($p->ticketMedio, 0, RoundingMode::Ceiling)->toInt()
                : null,
            custoFixoPorDia: $temDias ? $fixos->dividedBy($p->diasAbertos, self::ESCALA, RoundingMode::HalfUp) : null,
        );
    }

    /** meta_dia (pesos) = meta_mes × peso_do_dia ÷ Σ pesos dos dias abertos do mês. */
    public static function metaDiaPorPeso(BigDecimal|string $metaMes, string $peso, BigDecimal|string $somaPesos): ?BigDecimal
    {
        if (! BigDecimal::of($somaPesos)->isPositive()) {
            return null;
        }

        return BigDecimal::of($metaMes)->multipliedBy($peso)->dividedBy($somaPesos, self::ESCALA, RoundingMode::HalfUp);
    }

    /** lucro_projetado = faturamento × mc − custos_fixos_mes */
    public static function lucroProjetado(BigDecimal|string $faturamento, BigDecimal|string $mc, BigDecimal|string $custosFixos): BigDecimal
    {
        return BigDecimal::of($faturamento)->multipliedBy($mc)->minus($custosFixos);
    }

    /** margem_seguranca = (faturamento − ponto_equilibrio) ÷ faturamento */
    public static function margemSeguranca(BigDecimal|string $faturamento, ?BigDecimal $pontoEquilibrio): ?BigDecimal
    {
        $faturamento = BigDecimal::of($faturamento);

        if ($pontoEquilibrio === null || ! $faturamento->isPositive()) {
            return null;
        }

        return $faturamento->minus($pontoEquilibrio)->dividedBy($faturamento, self::ESCALA, RoundingMode::HalfUp);
    }

    /**
     * payback_meses = investimento ÷ caixa mensal, com caixa = lucro + depreciação (a depreciação não sai do caixa).
     * Null ("não se paga") com caixa ≤ 0.
     */
    public static function payback(BigDecimal|string $investimento, BigDecimal|string $lucroMedioMensal, BigDecimal|string $depreciacao = '0'): ?BigDecimal
    {
        $caixa = BigDecimal::of($lucroMedioMensal)->plus($depreciacao);

        return $caixa->isPositive()
            ? BigDecimal::of($investimento)->dividedBy($caixa, self::ESCALA, RoundingMode::HalfUp)
            : null;
    }

    /** projecao_fechamento = (faturado até hoje ÷ dias abertos passados) × dias abertos do mês */
    public static function projecaoFechamento(BigDecimal|string $faturadoAteHoje, int $diasPassados, int $diasAbertosMes): ?BigDecimal
    {
        if ($diasPassados < 1) {
            return null;
        }

        return BigDecimal::of($faturadoAteHoje)->multipliedBy($diasAbertosMes)->dividedBy($diasPassados, self::ESCALA, RoundingMode::HalfUp);
    }

    /**
     * "O que é a meta na prática": escala o mix de vendas até o faturamento da meta.
     * qtd_i = q_i × meta ÷ Σ(q × preço), arredondada para o inteiro mais próximo.
     *
     * @param  iterable<array{nome: string, quantidade: string, preco: string}>  $mix
     * @return array<string, int>
     */
    public static function traduzirMeta(BigDecimal|string $meta, iterable $mix): array
    {
        $mix = [...$mix];
        $faturamento = BigDecimal::sum('0', ...array_map(
            fn (array $item) => BigDecimal::of($item['quantidade'])->multipliedBy($item['preco']),
            $mix,
        ));

        if (! $faturamento->isPositive()) {
            return [];
        }

        $quantidades = [];

        foreach ($mix as $item) {
            $quantidades[$item['nome']] = BigDecimal::of($item['quantidade'])->multipliedBy($meta)
                ->dividedBy($faturamento, 0, RoundingMode::HalfUp)->toInt();
        }

        return $quantidades;
    }

    private static function vigente(DadosContaFixa $conta, DateTimeInterface $inicioMes, DateTimeInterface $fimMes): bool
    {
        return $conta->vigenciaInicio->format('Y-m-d') <= $fimMes->format('Y-m-d')
            && ($conta->vigenciaFim === null || $conta->vigenciaFim->format('Y-m-d') >= $inicioMes->format('Y-m-d'));
    }
}
