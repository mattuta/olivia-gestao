<?php

namespace App\Services;

use App\Domain\Indices\AgendaContas;
use App\Domain\Indices\SituacaoVencimento;
use App\Domain\Indices\Vencimento;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\PagamentoConta;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Liga contas fixas e pagamentos à AgendaContas: vencimentos do mês, vencidas, próximos dias e histórico.
 */
class ContasPagarService
{
    /** Até quantos meses para trás procurar conta vencida sem pagamento. */
    public const MESES_VENCIDAS = 12;

    /** @return list<Vencimento> */
    public function doMes(string $competencia, ?string $hoje = null): array
    {
        return AgendaContas::doMes(
            ContaFixa::query()->where('ativo', true)->get()->map->paraVencimento(),
            PagamentoConta::query()->where('competencia', $competencia)->get()->map->paraDados(),
            $competencia,
            $hoje ?? today()->toDateString(),
        );
    }

    /**
     * Vencidas sem pagamento, do mês da abertura (ou de 12 meses atrás) até hoje, mais antigas primeiro.
     *
     * @return list<Vencimento>
     */
    public function vencidas(?string $hoje = null): array
    {
        $hoje = CarbonImmutable::parse($hoje ?? today());
        $mes = $hoje->startOfMonth()->subMonths(self::MESES_VENCIDAS);

        if ($abertura = Configuracao::valor(Configuracao::DATA_ABERTURA)) {
            $mes = $mes->max(CarbonImmutable::parse($abertura)->startOfMonth());
        }

        $vencidas = [];

        for (; $mes <= $hoje; $mes = $mes->addMonth()) {
            foreach ($this->doMes($mes->format('Y-m'), $hoje->toDateString()) as $vencimento) {
                if ($vencimento->situacao === SituacaoVencimento::Vencida) {
                    $vencidas[] = $vencimento;
                }
            }
        }

        return $vencidas;
    }

    /**
     * Sem pagamento, vencendo (ou com o desconto acabando) de hoje até hoje + N dias.
     *
     * @return list<Vencimento>
     */
    public function proximos(?string $hoje = null, int $dias = 7): array
    {
        $hoje = CarbonImmutable::parse($hoje ?? today());
        $ate = $hoje->addDays($dias)->toDateString();
        $proximos = [];

        foreach (array_unique([$hoje->format('Y-m'), $hoje->addDays($dias)->format('Y-m')]) as $competencia) {
            foreach ($this->doMes($competencia, $hoje->toDateString()) as $vencimento) {
                $data = self::dataLimite($vencimento);

                if (! $vencimento->pago() && $data !== null && $data >= $hoje->toDateString() && $data <= $ate) {
                    $proximos[] = $vencimento;
                }
            }
        }

        usort($proximos, fn (Vencimento $a, Vencimento $b) => self::dataLimite($a) <=> self::dataLimite($b));

        return $proximos;
    }

    /** Data que importa agora: fim do desconto enquanto ele vale, senão o vencimento. */
    public static function dataLimite(Vencimento $vencimento): ?string
    {
        return $vencimento->situacao === SituacaoVencimento::ComDesconto ? $vencimento->dataDesconto : $vencimento->data;
    }

    /**
     * Previsto × pago dos últimos N meses (o atual por último).
     *
     * @return list<array{competencia: string, previsto: BigDecimal, pago: BigDecimal}>
     */
    public function historico(?string $hoje = null, int $meses = 12): array
    {
        $hoje = CarbonImmutable::parse($hoje ?? today());
        $linhas = [];

        for ($i = $meses - 1; $i >= 0; $i--) {
            $competencia = $hoje->startOfMonth()->subMonths($i)->format('Y-m');
            $totais = AgendaContas::totais($this->doMes($competencia, $hoje->toDateString()));
            $linhas[] = ['competencia' => $competencia, 'previsto' => $totais['previsto'], 'pago' => $totais['pago']];
        }

        return $linhas;
    }

    /** Vencimento de uma conta numa competência (null se ela não vence nesse mês). */
    public function vencimento(ContaFixa $conta, string $competencia, ?string $hoje = null): ?Vencimento
    {
        foreach ($this->doMes($competencia, $hoje) as $vencimento) {
            if ((int) $vencimento->dados->id === $conta->id) {
                return $vencimento;
            }
        }

        return null;
    }

    /** Registra (ou corrige) o pagamento da conta na competência. */
    public function pagar(ContaFixa $conta, string $competencia, string $data, string $valor, ?string $observacoes = null): PagamentoConta
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $competencia)) {
            throw new InvalidArgumentException('Competência inválida.');
        }

        return PagamentoConta::query()->updateOrCreate(
            ['conta_fixa_id' => $conta->id, 'competencia' => $competencia],
            ['data' => $data, 'valor' => $valor, 'observacoes' => $observacoes],
        );
    }
}
