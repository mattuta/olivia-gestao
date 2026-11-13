<?php

namespace Database\Seeders;

use App\Domain\Indices\Recorrencia;
use App\Models\ContaFixa;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Dados financeiros reais: só o aluguel (R$ 1.000 nos meses 1–6, R$ 1.200 a partir do 7).
 * O resto (data de abertura, meios de pagamento, demais contas) é cadastrado na tela — ver "Primeiros passos" no Início.
 */
class FinanceiroSeeder extends Seeder
{
    /** Mês previsto da abertura: as vigências do aluguel partem dele (ajustar na tela se mudar). */
    public const ABERTURA = '2026-12-01';

    public function run(): void
    {
        $abertura = CarbonImmutable::parse(self::ABERTURA);
        $observacao = 'Vigência a partir da abertura prevista ('.$abertura->format('m/Y').'); ajuste se a data mudar.';

        foreach ([
            ['1000.00', $abertura, $abertura->addMonths(6)->subDay(), 'Meses 1–6. '.$observacao],
            ['1200.00', $abertura->addMonths(6), null, 'A partir do mês 7.'],
        ] as [$valor, $inicio, $fim, $observacoes]) {
            ContaFixa::query()->firstOrCreate(
                ['nome' => 'Aluguel', 'valor' => $valor],
                [
                    'categoria' => 'Ocupação',
                    'recorrencia' => Recorrencia::Mensal,
                    'vigencia_inicio' => $inicio->toDateString(),
                    'vigencia_fim' => $fim?->toDateString(),
                    'observacoes' => $observacoes,
                ],
            );
        }
    }
}
