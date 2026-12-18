<?php

use App\Domain\Indices\ModalidadePagamento;
use App\Filament\Pages\CompararMaquininhas;
use App\Filament\Resources\Maquininhas\Pages\ManageMaquininhas;
use App\Models\FechamentoDiario;
use App\Models\Maquininha;
use App\Models\MeioPagamento;
use App\Models\User;
use App\Services\IndicesService;
use App\Services\MaquininhasService;
use App\Support\Perfil;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Database\Seeders\CenarioExemploSeeder;
use Livewire\Livewire;

beforeEach(function () {
    // Pix 50% a 0%, débito 30% a 1,5%, crédito 20% a 3,5%; novembro/2026 com 25 dias abertos
    $this->seed(CenarioExemploSeeder::class);
    $this->dinheiro = MeioPagamento::query()->create(['nome' => 'Dinheiro', 'taxa_percentual' => '0', 'participacao_estimada' => '0']);
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));

    $this->atual = Maquininha::query()->create(['nome' => 'Atual', 'taxa_debito' => '0.0199', 'taxa_credito' => '0.0498', 'taxa_parcelado' => '0.0699', 'taxa_pix' => '0.0099', 'atual' => true]);
    $this->nova = Maquininha::query()->create(['nome' => 'Nova', 'plano' => 'Mensal', 'taxa_debito' => '0.0099', 'taxa_credito' => '0.0249', 'taxa_parcelado' => '0.0399', 'taxa_pix' => '0.005', 'mensalidade' => '69.90']);
});

it('adivinha a modalidade dos meios pelo nome', function () {
    expect(MeioPagamento::firstWhere('nome', 'Débito')->modalidade)->toBe(ModalidadePagamento::Debito)
        ->and(MeioPagamento::firstWhere('nome', 'Crédito')->modalidade)->toBe(ModalidadePagamento::Credito)
        ->and(MeioPagamento::firstWhere('nome', 'Pix')->modalidade)->toBe(ModalidadePagamento::Pix)
        ->and($this->dinheiro->modalidade)->toBe(ModalidadePagamento::Fora);
});

it('sugere o volume pelos fechamentos e, sem eles, pela meta (caso 23.2)', function () {
    $servico = app(MaquininhasService::class);
    $hoje = CarbonImmutable::parse('2026-11-20');

    // Sem fechamento: meta do mês × participação estimada
    $meta = app(IndicesService::class)->doMes(2026, 11)->resultado->metaMes;
    $semFechamento = $servico->volumesSugeridos($hoje);
    expect($semFechamento['volumes']['debito'])->toBe((string) $meta->multipliedBy('0.3')->toScale(2, RoundingMode::HalfUp))
        ->and($semFechamento['volumes']['parcelado'])->toBe('0.00')
        ->and($semFechamento['origem'])->toContain('meta do mês');

    $debito = MeioPagamento::firstWhere('nome', 'Débito');
    $credito = MeioPagamento::firstWhere('nome', 'Crédito');
    foreach ([['2026-11-17', '200', '100'], ['2026-11-18', '100', '0']] as [$data, $valorDebito, $valorCredito]) {
        $fechamento = FechamentoDiario::query()->create(['data' => $data, 'faturamento_total' => '1000']);
        $fechamento->pagamentos()->create(['meio_pagamento_id' => $debito->id, 'valor' => $valorDebito]);
        $fechamento->pagamentos()->create(['meio_pagamento_id' => $credito->id, 'valor' => $valorCredito]);
        $fechamento->pagamentos()->create(['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '500']);
    }

    // débito 300 ÷ 2 × 25 = 3.750; crédito 100 ÷ 2 × 25 = 1.250; dinheiro fora
    expect($servico->volumesSugeridos($hoje))->toBe([
        'volumes' => ['debito' => '3750.00', 'credito' => '1250.00', 'parcelado' => '0.00', 'pix' => '0.00'],
        'origem' => 'Média de 2 fechamento(s) dos últimos 90 dias × 25 dias abertos neste mês.',
    ]);
});

it('compara na tela e usa as taxas da escolhida nos meios de pagamento (caso 23.2)', function () {
    Livewire::test(CompararMaquininhas::class)
        ->set('volumes', ['debito' => '6.000', 'credito' => '3000,00', 'parcelado' => '', 'pix' => '1000'])
        ->assertSeeInOrder(['Mensal', 'R$ 209,00', 'economiza R$ 69,70', 'Atual', 'R$ 278,70'])
        ->set('volumes.debito', '-1')
        ->assertSee('não pode ser negativo')
        ->call('aplicar', $this->nova->id)
        ->assertNotified('Taxas de Nova — Mensal nos meios de pagamento');

    expect((string) MeioPagamento::firstWhere('nome', 'Débito')->taxa_percentual)->toBe('0.0099')
        ->and((string) MeioPagamento::firstWhere('nome', 'Crédito')->taxa_percentual)->toBe('0.0249')
        ->and((string) MeioPagamento::firstWhere('nome', 'Pix')->taxa_percentual)->toBe('0.0050')
        ->and((string) $this->dinheiro->fresh()->taxa_percentual)->toBe('0.0000')
        ->and($this->nova->fresh()->atual)->toBeTrue()
        ->and($this->atual->fresh()->atual)->toBeFalse();
});

it('cadastra maquininha com as taxas em %', function () {
    Livewire::test(ManageMaquininhas::class)
        ->callAction('create', [
            'nome' => 'Outra', 'taxa_debito' => '1.37', 'taxa_credito' => '3.15', 'taxa_parcelado' => '4.99', 'taxa_pix' => '0',
            'mensalidade' => '0', 'preco_maquina' => '238.80', 'meses_diluir' => '12',
        ])
        ->assertHasNoActionErrors()
        ->assertSee('R$ 19,90');

    expect((string) Maquininha::firstWhere('nome', 'Outra')->taxa_debito)->toBe('0.0137');

    Livewire::test(ManageMaquininhas::class)
        ->callAction('create', ['nome' => 'Sem meses', 'taxa_debito' => '1', 'taxa_credito' => '1', 'taxa_parcelado' => '1', 'taxa_pix' => '0', 'mensalidade' => '0', 'preco_maquina' => '100'])
        ->assertHasActionErrors(['meses_diluir' => 'required']);
});

it('o colaborador não acessa', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    $this->get(CompararMaquininhas::getUrl())->assertForbidden();
    $this->get(ManageMaquininhas::getUrl())->assertForbidden();
});
