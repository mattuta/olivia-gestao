<?php

use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\PainelMes;
use App\Filament\Pages\ProjecaoAnual;
use App\Filament\Pages\SimuladorCenarios;
use App\Filament\Resources\CalendarioExcecoes\Pages\ManageCalendarioExcecoes;
use App\Filament\Resources\ContasFixas\Pages\ManageContasFixas;
use App\Filament\Resources\Equipamentos\Pages\ManageEquipamentos;
use App\Filament\Resources\MeiosPagamento\Pages\ManageMeiosPagamento;
use App\Models\CalendarioExcecao;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\Equipamento;
use App\Models\FechamentoDiario;
use App\Models\MeioPagamento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CenarioExemploSeeder;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed(CenarioExemploSeeder::class);
});

it('mostra ponto de equilíbrio, metas e custos fixos no painel do mês (casos 5.1 a 5.7)', function () {
    Livewire::test(PainelMes::class)
        ->set('mes', '2026-11')
        ->assertSee('mês 1 desde a abertura')
        ->assertSee('25 dias abertos')
        ->assertSee('R$ 5.482,16')
        ->assertSee('R$ 7.760,06')
        ->assertSee('R$ 3.610,00')
        ->assertSee('65,9%')
        ->assertSee('1,15%')
        ->assertSee('CMV informado na configuração');
});

it('simula faturamento no painel: lucro, margem de segurança e payback (casos 5.10 a 5.12)', function () {
    Livewire::test(PainelMes::class)
        ->set('mes', '2026-11')
        ->set('faturamento', '6500')
        ->assertSee('R$ 670,25')
        ->assertSee('15,7%')
        // 15.000 ÷ (670,25 + 100 de depreciação)
        ->assertSee('19,5 meses')
        ->assertSee('pelo caixa: lucro + depreciação (R$ 100,00)')
        ->set('faturamento', '')
        ->assertSee('R$ 1.500,00')
        ->assertSee('9,4 meses');
});

it('avisa quando o ponto de equilíbrio é impossível e o payback não se paga (casos 5.16 e MC ≤ 0)', function () {
    Configuracao::definir(Configuracao::CMV_PADRAO, '0.96');

    Livewire::test(PainelMes::class)
        ->set('mes', '2026-11')
        ->assertSee('Ponto de equilíbrio impossível')
        ->set('faturamento', '6500')
        ->assertSee('não se paga');
});

it('mostra a projeção de 12 meses com o aluguel novo no mês 7 (caso 5.9)', function () {
    Livewire::test(ProjecaoAnual::class)
        ->assertSee('Novembro/2026')
        ->assertSee('Outubro/2027')
        ->assertSee('R$ 3.810,00')
        ->assertSee('R$ 5.785,88');
});

it('compara cenário com o atual sem gravar', function () {
    Livewire::test(SimuladorCenarios::class)
        ->set('mes', '2026-11')
        ->set('ajusteFixos', '200')
        ->set('variacaoPreco', '10')
        ->assertSee('R$ 3.810,00')
        ->assertSee('R$ 19,80')
        ->assertSee('R$ 5.555,78')
        ->set('variacaoPreco', '-100')
        ->assertSee('A variação de preço precisa ser maior que −100%.');

    expect(ContaFixa::query()->sum('valor'))->toEqual(4710);
});

it('salva a configuração financeira convertendo percentuais e dias', function () {
    Livewire::test(ConfiguracaoFinanceira::class)
        ->assertFormSet([
            'perdas_percentual' => '3',
            'cmv_padrao' => '30',
            'pesos.d6' => '2',
            'lucro_desejado_mensal' => '1500',
        ])
        ->fillForm([
            'perdas_percentual' => '5',
            'dias_funcionamento' => ['1', '2', '3', '4', '5', '6'],
            'pesos.d1' => '0.8',
            'taxas_venda_percentual' => '2.5',
        ])
        ->call('salvar')
        ->assertHasNoFormErrors()
        ->assertNotified('Configuração salva');

    expect(Configuracao::valor(Configuracao::PERDAS_PERCENTUAL))->toBe('0.0500')
        ->and(Configuracao::valor(Configuracao::TAXAS_VENDA_PERCENTUAL))->toBe('0.0250')
        ->and(Configuracao::json(Configuracao::DIAS_FUNCIONAMENTO))->toBe([1, 2, 3, 4, 5, 6])
        ->and(Configuracao::json(Configuracao::PESOS_DIA)['1'])->toBe('0.8')
        ->and(Configuracao::json(Configuracao::PESOS_DIA)['6'])->toBe('2');
});

it('cadastra conta fixa e cria novo valor encerrando o anterior', function () {
    Livewire::test(ManageContasFixas::class)
        ->callAction(CreateAction::class, data: [
            'nome' => 'Alvará',
            'categoria' => 'Impostos',
            'valor' => '600',
            'recorrencia' => 'anual',
            'vigencia_inicio' => '2026-11-01',
        ])
        ->assertHasNoActionErrors();

    $internet = ContaFixa::query()->where('nome', 'Internet')->firstOrFail();

    Livewire::test(ManageContasFixas::class)
        ->callTableAction('replicate', $internet, data: ['valor' => '120', 'vigencia_inicio' => '2027-03-01'])
        ->assertHasNoTableActionErrors();

    $nova = ContaFixa::query()->where('nome', 'Internet')->where('valor', 120)->firstOrFail();

    expect(ContaFixa::query()->where('nome', 'Alvará')->first()->recorrencia->value)->toBe('anual')
        ->and($internet->fresh()->vigencia_fim->toDateString())->toBe('2027-02-28')
        ->and($nova->vigencia_inicio->toDateString())->toBe('2027-03-01')
        ->and($nova->vigencia_fim)->toBeNull();
});

it('cadastra equipamento e meio de pagamento em %', function () {
    Livewire::test(ManageEquipamentos::class)
        ->callAction(CreateAction::class, data: [
            'nome' => 'Máquina de espresso',
            'valor_compra' => '1200',
            'data_aquisicao' => '2026-11-01',
            'vida_util_meses' => 36,
            'entra_no_pe' => true,
        ])
        ->assertHasNoActionErrors();

    Livewire::test(ManageMeiosPagamento::class)
        ->assertSee('Taxa média: 1,15%')
        ->callAction(CreateAction::class, data: [
            'nome' => 'Voucher',
            'taxa_percentual' => '6.5',
            'participacao_estimada' => '0',
        ])
        ->assertHasNoActionErrors();

    expect(Equipamento::query()->where('nome', 'Máquina de espresso')->value('vida_util_meses'))->toBe(36)
        ->and(MeioPagamento::query()->where('nome', 'Voucher')->first()->taxa_percentual)->toBe('0.0650');
});

it('avisa quando as participações não somam 100%', function () {
    MeioPagamento::query()->where('nome', 'Pix')->update(['participacao_estimada' => '0.40']);

    Livewire::test(ManageMeiosPagamento::class)
        ->assertSee('participações somam 90,0% — atenção: deveria dar 100%');
});

/** Fechamento de hoje − $diasAtras com os valores recebidos por meio (nome => valor). */
function fechamentoComPagamentos(int $diasAtras, array $valores): void
{
    $fechamento = FechamentoDiario::query()->create([
        'data' => CarbonImmutable::today()->subDays($diasAtras)->toDateString(),
        'faturamento_total' => (string) array_sum($valores),
    ]);

    foreach ($valores as $nome => $valor) {
        $fechamento->pagamentos()->create(['meio_pagamento_id' => MeioPagamento::query()->where('nome', $nome)->value('id'), 'valor' => $valor]);
    }
}

it('usa a participação real dos fechamentos dos últimos 90 dias (caso 5.17)', function () {
    fechamentoComPagamentos(1, ['Pix' => '400.00', 'Débito' => '150.00', 'Crédito' => '50.00']);
    fechamentoComPagamentos(30, ['Pix' => '200.00', 'Débito' => '100.00', 'Crédito' => '100.00']);
    fechamentoComPagamentos(120, ['Crédito' => '5000.00']); // fora da janela
    MeioPagamento::query()->create(['nome' => 'Voucher', 'taxa_percentual' => '0.065', 'participacao_estimada' => '0', 'ativo' => false]);
    fechamentoComPagamentos(2, ['Voucher' => '80.00']);

    Livewire::test(ManageMeiosPagamento::class)
        ->assertSee('Real (90 dias)')
        ->assertSee('60,0%')
        ->assertActionExists('participacaoReal', fn (Action $action) => $action->getModalDescription()
            === 'Recebido nos fechamentos dos últimos 90 dias (3 fechamentos): Crédito 20,0% → 15,0% · Débito 30,0% → 25,0% · Pix 50,0% → 60,0%. '
            .'Taxa média: 1,15% → 0,90%. Fora da conta (meios inativos): Voucher.')
        ->callAction('participacaoReal')
        ->assertNotified('Participações atualizadas pelos fechamentos');

    expect(MeioPagamento::query()->where('ativo', true)->orderBy('nome')->pluck('participacao_estimada', 'nome')->all())
        ->toBe(['Crédito' => '0.1500', 'Débito' => '0.2500', 'Pix' => '0.6000'])
        ->and(MeioPagamento::query()->where('nome', 'Voucher')->value('participacao_estimada'))->toBe('0.0000');
});

it('não muda a participação sem recebimentos nos fechamentos', function () {
    fechamentoComPagamentos(120, ['Pix' => '100.00']);

    Livewire::test(ManageMeiosPagamento::class)
        ->callAction('participacaoReal')
        ->assertNotified('Nenhum recebimento nos fechamentos dos últimos 90 dias');

    expect(MeioPagamento::query()->where('nome', 'Pix')->value('participacao_estimada'))->toBe('0.5000');
});

it('cadastra feriado e bloqueia data repetida', function () {
    Livewire::test(ManageCalendarioExcecoes::class)
        ->callAction(CreateAction::class, data: ['data' => '2026-11-15', 'aberto' => false, 'motivo' => 'Proclamação da República'])
        ->assertHasNoActionErrors()
        ->callAction(CreateAction::class, data: ['data' => '2026-11-15', 'aberto' => true])
        ->assertHasActionErrors(['data']);

    expect(CalendarioExcecao::query()->count())->toBe(1);

    Livewire::test(PainelMes::class)
        ->set('mes', '2026-11')
        ->assertSee('24 dias abertos');
});
