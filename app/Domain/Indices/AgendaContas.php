<?php

namespace App\Domain\Indices;

use Brick\Math\BigDecimal;
use DateTimeImmutable;

/**
 * Agenda das contas fixas (seção 6 de docs/06): o que vence em cada mês, com desconto e pagamento.
 * Visão de caixa: a conta anual vence inteira no mês dela (no ponto de equilíbrio ela entra ÷ 12).
 */
final class AgendaContas
{
    /**
     * Vencimentos da competência "Y-m", em ordem de data (sem dia por último).
     *
     * @param  iterable<DadosVencimentoConta>  $contas
     * @param  iterable<DadosPagamentoConta>  $pagamentos
     * @return list<Vencimento>
     */
    public static function doMes(iterable $contas, iterable $pagamentos, string $competencia, string $hoje): array
    {
        $inicio = new DateTimeImmutable($competencia.'-01');
        $fim = $inicio->modify('last day of this month');
        $pagos = [];

        foreach ($pagamentos as $pagamento) {
            if ($pagamento->competencia === $competencia) {
                $pagos[$pagamento->contaId] = $pagamento;
            }
        }

        $vencimentos = [];

        foreach ($contas as $dados) {
            if (! self::venceNoMes($dados, $inicio, $fim)) {
                continue;
            }

            $data = $dados->diaVencimento === null ? null : self::dia($inicio, $dados->diaVencimento);
            $dataDesconto = $dados->temDesconto() ? self::dia($inicio, min($dados->diaDesconto, $dados->diaVencimento ?? 31)) : null;
            $pagamento = $pagos[$dados->id] ?? null;

            $vencimentos[] = new Vencimento(
                dados: $dados,
                competencia: $competencia,
                data: $data,
                dataDesconto: $dataDesconto,
                valor: BigDecimal::of($dados->conta->valor),
                valorComDesconto: $dados->temDesconto() ? BigDecimal::of($dados->valorComDesconto) : null,
                pagamento: $pagamento,
                situacao: match (true) {
                    $pagamento !== null => SituacaoVencimento::Paga,
                    $dataDesconto !== null && $hoje <= $dataDesconto => SituacaoVencimento::ComDesconto,
                    $data === null => SituacaoVencimento::SemDia,
                    $hoje === $data => SituacaoVencimento::VenceHoje,
                    $hoje > $data => SituacaoVencimento::Vencida,
                    default => SituacaoVencimento::AVencer,
                },
            );
        }

        usort($vencimentos, fn (Vencimento $a, Vencimento $b) => [$a->data ?? '9999', $a->dados->conta->nome] <=> [$b->data ?? '9999', $b->dados->conta->nome]);

        return $vencimentos;
    }

    /**
     * @param  list<Vencimento>  $vencimentos
     * @return array{previsto: BigDecimal, pago: BigDecimal, aPagar: BigDecimal, vencido: BigDecimal, economia: BigDecimal, descontoDisponivel: BigDecimal}
     */
    public static function totais(array $vencimentos): array
    {
        $totais = array_fill_keys(['previsto', 'pago', 'aPagar', 'vencido', 'economia', 'descontoDisponivel'], BigDecimal::zero());

        foreach ($vencimentos as $vencimento) {
            $totais['previsto'] = $totais['previsto']->plus($vencimento->valor);

            if ($vencimento->pago()) {
                $totais['pago'] = $totais['pago']->plus($vencimento->pagamento->valor);
                $totais['economia'] = $totais['economia']->plus($vencimento->economia());

                continue;
            }

            $totais['aPagar'] = $totais['aPagar']->plus($vencimento->valor);

            if ($vencimento->situacao === SituacaoVencimento::Vencida) {
                $totais['vencido'] = $totais['vencido']->plus($vencimento->valor);
            }

            if ($vencimento->situacao === SituacaoVencimento::ComDesconto) {
                $totais['descontoDisponivel'] = $totais['descontoDisponivel']->plus($vencimento->valor->minus($vencimento->valorComDesconto));
            }
        }

        return $totais;
    }

    /**
     * Total previsto por categoria (maior primeiro).
     *
     * @param  list<Vencimento>  $vencimentos
     * @return array<string, BigDecimal>
     */
    public static function porCategoria(array $vencimentos): array
    {
        $categorias = [];

        foreach ($vencimentos as $vencimento) {
            $categoria = $vencimento->dados->conta->categoria ?? 'Sem categoria';
            $categorias[$categoria] = ($categorias[$categoria] ?? BigDecimal::zero())->plus($vencimento->valor);
        }

        uasort($categorias, fn (BigDecimal $a, BigDecimal $b) => $b->compareTo($a));

        return $categorias;
    }

    /**
     * Mensal: todo mês vigente. Anual: no mês do vencimento (ou do início da vigência). Eventual: só no mês do início.
     * Vigente = em qualquer dia do mês (mesma regra dos índices).
     */
    private static function venceNoMes(DadosVencimentoConta $dados, DateTimeImmutable $inicio, DateTimeImmutable $fim): bool
    {
        $conta = $dados->conta;

        if ($conta->vigenciaInicio->format('Y-m-d') > $fim->format('Y-m-d')
            || ($conta->vigenciaFim !== null && $conta->vigenciaFim->format('Y-m-d') < $inicio->format('Y-m-d'))) {
            return false;
        }

        return match ($conta->recorrencia) {
            Recorrencia::Mensal => true,
            Recorrencia::Anual => (int) $inicio->format('n') === ($dados->mesVencimento ?? (int) $conta->vigenciaInicio->format('n')),
            Recorrencia::Eventual => $conta->vigenciaInicio->format('Y-m') === $inicio->format('Y-m'),
        };
    }

    /** Dia do mês; o que não existe (31 em fevereiro) vira o último dia. */
    private static function dia(DateTimeImmutable $inicio, int $dia): string
    {
        return $inicio->setDate((int) $inicio->format('Y'), (int) $inicio->format('n'), min($dia, (int) $inicio->format('t')))->format('Y-m-d');
    }
}
