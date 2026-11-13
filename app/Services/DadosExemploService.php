<?php

namespace App\Services;

use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\Equipamento;
use App\Models\FechamentoPagamento;
use App\Models\MeioPagamento;
use App\Models\RegistroAtividade;
use Brick\Math\BigDecimal;
use Database\Seeders\FinanceiroSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Encontra e remove o cenário de exemplo (CenarioExemploSeeder) de um banco que vai ser usado de verdade.
 * Só remove o que ainda está igual ao exemplo e não foi usado (conta paga, meio com fechamento ficam).
 */
class DadosExemploService
{
    private const OBS_EXEMPLO = 'Exemplo — editar com o valor real.';

    /** Aluguel do exemplo: abertura provisória em 01/11/2026 (o real parte da abertura prevista). */
    private const ALUGUEL_EXEMPLO = [['1000.00', '2026-11-01', 'Meses 1–6.'], ['1200.00', '2027-05-01', 'A partir do mês 7.']];

    private const MEIOS_EXEMPLO = [['Pix', '0', '0.50'], ['Débito', '0.015', '0.30'], ['Crédito', '0.035', '0.20']];

    private const CONFIGURACOES_EXEMPLO = [
        Configuracao::DATA_ABERTURA => '2026-11-01',
        Configuracao::PESOS_DIA => '{"0":"1.5","1":"1","2":"1","3":"1","4":"1","5":"1","6":"2"}',
        Configuracao::LUCRO_DESEJADO_MENSAL => '1500',
        Configuracao::TICKET_MEDIO_ESTIMADO => '18',
        Configuracao::INVESTIMENTO_INICIAL => '15000',
    ];

    /**
     * O que seria removido, para mostrar antes de confirmar.
     *
     * @return array{contas: list<ContaFixa>, equipamentos: list<Equipamento>, meios: list<MeioPagamento>, configuracoes: list<string>}
     */
    public function encontrar(): array
    {
        // Conta paga ou com vencimento preenchido já foi mexida: fica
        $intocadas = ContaFixa::query()->whereDoesntHave('pagamentos')
            ->whereNull('dia_vencimento')->whereNull('dia_desconto')->whereNull('valor_com_desconto')
            ->get();

        $aluguel = $intocadas->filter(function (ContaFixa $conta) {
            foreach (self::ALUGUEL_EXEMPLO as [$valor, $inicio, $observacoes]) {
                if ($conta->nome === 'Aluguel' && (string) $conta->valor === $valor && $conta->vigencia_inicio->toDateString() === $inicio && $conta->observacoes === $observacoes) {
                    return true;
                }
            }

            return false;
        });

        // As duas faixas do aluguel saem juntas ou ficam juntas (senão sobraria só os meses 1–6)
        $contas = $intocadas->filter(fn (ContaFixa $conta) => $conta->observacoes === self::OBS_EXEMPLO)
            ->merge($aluguel->count() === count(self::ALUGUEL_EXEMPLO) ? $aluguel : []);

        $meios = MeioPagamento::query()->get()->filter(function (MeioPagamento $meio) {
            if (FechamentoPagamento::query()->where('meio_pagamento_id', $meio->id)->exists()) {
                return false;
            }

            foreach (self::MEIOS_EXEMPLO as [$nome, $taxa, $participacao]) {
                if ($meio->nome === $nome && BigDecimal::of($meio->taxa_percentual)->isEqualTo($taxa) && BigDecimal::of($meio->participacao_estimada)->isEqualTo($participacao)) {
                    return true;
                }
            }

            return false;
        });

        $configuracoes = array_keys(array_filter(
            self::CONFIGURACOES_EXEMPLO,
            fn (string $valor, string $chave) => Configuracao::query()->where('chave', $chave)->value('valor') === $valor,
            ARRAY_FILTER_USE_BOTH,
        ));

        return [
            'contas' => $contas->values()->all(),
            'equipamentos' => Equipamento::query()->where('nome', 'Equipamentos (exemplo)')->get()->all(),
            'meios' => $meios->values()->all(),
            'configuracoes' => $configuracoes,
        ];
    }

    public function existe(): bool
    {
        return collect($this->encontrar())->flatten()->isNotEmpty();
    }

    /**
     * Remove o exemplo; configurações voltam ao padrão. Se o aluguel de exemplo saiu, cria o real (FinanceiroSeeder).
     *
     * @return array{contas: int, equipamentos: int, meios: int, configuracoes: int}
     */
    public function remover(): array
    {
        $encontrados = $this->encontrar();

        DB::transaction(function () use ($encontrados) {
            foreach ([...$encontrados['contas'], ...$encontrados['equipamentos'], ...$encontrados['meios']] as $registro) {
                $registro->delete();
            }

            Configuracao::query()->whereIn('chave', $encontrados['configuracoes'])->delete();

            if (! ContaFixa::query()->where('nome', 'Aluguel')->exists()) {
                (new FinanceiroSeeder)->run();
            }
        });

        $removidos = array_map('count', $encontrados);
        RegistroAtividade::registrar('acao', "Removeu os dados de exemplo: {$removidos['contas']} conta(s), {$removidos['equipamentos']} equipamento(s), {$removidos['meios']} meio(s) de pagamento, {$removidos['configuracoes']} configuração(ões)");

        return $removidos;
    }
}
