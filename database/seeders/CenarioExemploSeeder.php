<?php

namespace Database\Seeders;

use App\Domain\Indices\Recorrencia;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\Equipamento;
use App\Models\MeioPagamento;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Cenário de exemplo dos casos 5.x de docs/05-casos-de-teste.md (testes e demonstração).
 * Não roda no `db:seed`: os dados reais ficam no FinanceiroSeeder. Para tirar do banco: `php artisan olivia:limpar-exemplo`.
 */
class CenarioExemploSeeder extends Seeder
{
    /** Data de abertura provisória: ajustar em Configuração financeira (as vigências do aluguel partem dela). */
    public const ABERTURA = '2026-11-01';

    public function run(): void
    {
        $abertura = CarbonImmutable::parse(self::ABERTURA);
        $exemplo = 'Exemplo — editar com o valor real.';

        foreach ([
            ['Aluguel', 'Ocupação', '1000.00', $abertura, $abertura->addMonths(6)->subDay(), 'Meses 1–6.'],
            ['Aluguel', 'Ocupação', '1200.00', $abertura->addMonths(6), null, 'A partir do mês 7.'],
            ['DAS do MEI', 'Impostos', '80.00', $abertura, null, $exemplo],
            ['Energia (parte fixa)', 'Utilidades', '250.00', $abertura, null, $exemplo],
            ['Água', 'Utilidades', '80.00', $abertura, null, $exemplo],
            ['Internet', 'Utilidades', '100.00', $abertura, null, $exemplo],
            ['Pró-labore', 'Pessoas', '2000.00', $abertura, null, $exemplo],
        ] as [$nome, $categoria, $valor, $inicio, $fim, $observacoes]) {
            ContaFixa::query()->firstOrCreate(
                ['nome' => $nome, 'valor' => $valor],
                [
                    'categoria' => $categoria,
                    'vigencia_inicio' => $inicio->toDateString(),
                    'recorrencia' => Recorrencia::Mensal,
                    'vigencia_fim' => $fim?->toDateString(),
                    'observacoes' => $observacoes,
                ],
            );
        }

        Equipamento::query()->firstOrCreate(['nome' => 'Equipamentos (exemplo)'], [
            'valor_compra' => '6000.00',
            'data_aquisicao' => $abertura->toDateString(),
            'vida_util_meses' => 60,
            'observacoes' => 'Exemplo — cadastrar cada equipamento (máquina de espresso, moedor, geladeira…).',
        ]);

        foreach ([['Pix', '0', '0.50'], ['Débito', '0.015', '0.30'], ['Crédito', '0.035', '0.20']] as [$nome, $taxa, $participacao]) {
            MeioPagamento::query()->firstOrCreate(['nome' => $nome], ['taxa_percentual' => $taxa, 'participacao_estimada' => $participacao]);
        }

        $configuracoes = [
            Configuracao::DATA_ABERTURA => self::ABERTURA,
            Configuracao::DIAS_FUNCIONAMENTO => '[2,3,4,5,6,0]',
            Configuracao::PESOS_DIA => '{"0":"1.5","1":"1","2":"1","3":"1","4":"1","5":"1","6":"2"}',
            Configuracao::LUCRO_DESEJADO_MENSAL => '1500',
            Configuracao::PERDAS_PERCENTUAL => '0.03',
            Configuracao::CMV_PADRAO => '0.30',
            Configuracao::TICKET_MEDIO_ESTIMADO => '18',
            Configuracao::INVESTIMENTO_INICIAL => '15000',
        ];

        // Não sobrescreve o que já foi editado (só o que ainda está no padrão ou não existe)
        foreach ($configuracoes as $chave => $valor) {
            $atual = Configuracao::query()->where('chave', $chave)->first();

            if ($atual === null || $atual->valor === Configuracao::PADROES[$chave]) {
                Configuracao::definir($chave, $valor);
            }
        }
    }
}
