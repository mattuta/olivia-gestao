<?php

use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Pages\ConfiguracaoPdv;
use App\Filament\Pages\Dashboard;
use App\Filament\Pdv\Pages\CaixaPdv;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Models\Caixa;
use App\Models\CaixaMovimento;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\RegistroAtividade;
use App\Models\User;
use App\Models\Venda;
use App\Services\CaixaService;
use App\Support\Perfil;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-02 07:00');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
});

function ligarPdv(object $teste): void
{
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $teste->dinheiro->id);
}

it('desligado, o caixa não existe para ninguém e só o dono vê a configuração do PDV', function () {
    $this->actingAs($this->dono);
    $this->get(CaixaPdv::getUrl(panel: 'pdv'))->assertForbidden();
    $this->get(ConfiguracaoPdv::getUrl(panel: 'admin'))->assertOk();

    $this->actingAs($this->colaborador);
    $this->get(CaixaPdv::getUrl(panel: 'pdv'))->assertForbidden();
    $this->get(ConfiguracaoPdv::getUrl(panel: 'admin'))->assertForbidden();
});

it('o dono liga o PDV escolhendo o meio dinheiro', function () {
    $this->actingAs($this->dono);

    Livewire::test(ConfiguracaoPdv::class)
        ->fillForm([Configuracao::PDV_ATIVO => true, Configuracao::PDV_MEIO_DINHEIRO_ID => null])
        ->call('salvar')
        ->assertHasFormErrors([Configuracao::PDV_MEIO_DINHEIRO_ID => 'required']);

    expect(Configuracao::pdvAtivo())->toBeFalse();

    Livewire::test(ConfiguracaoPdv::class)
        ->fillForm([Configuracao::PDV_ATIVO => true, Configuracao::PDV_MEIO_DINHEIRO_ID => $this->dinheiro->id, Configuracao::PDV_DESCONTO_MAX_COLABORADOR => '15'])
        ->call('salvar')
        ->assertHasNoFormErrors();

    expect(Configuracao::pdvAtivo())->toBeTrue()
        ->and(Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID))->toBe((string) $this->dinheiro->id)
        ->and(Configuracao::valor(Configuracao::PDV_DESCONTO_MAX_COLABORADOR))->toBe('0.1500');

    $this->actingAs($this->colaborador)->get(CaixaPdv::getUrl(panel: 'pdv'))->assertOk();
});

it('o colaborador abre, lança sangria e suprimento e fecha o caixa com a diferença (19.6)', function () {
    ligarPdv($this);
    $this->actingAs($this->colaborador);

    Livewire::test(CaixaPdv::class)
        ->assertSee('Nenhum caixa aberto')
        ->assertActionHidden('fechar')
        ->callAction('abrir', data: ['fundo_troco' => '100.00'])
        ->assertHasNoActionErrors()
        ->assertActionHidden('abrir')
        ->callAction(CaixaMovimento::SUPRIMENTO, data: ['valor' => '50.00', 'motivo' => 'troco'])
        ->callAction(CaixaMovimento::SANGRIA, data: ['valor' => '80.00', 'motivo' => 'depósito'])
        ->assertSee('Esperado na gaveta')
        ->assertSee('R$ 70,00');

    $caixa = Caixa::sole();

    // vendas em dinheiro de 11,25 e 6,25 (troco já descontado) e uma cancelada que não conta
    foreach ([['11.25', StatusVenda::Paga], ['6.25', StatusVenda::Paga], ['9.00', StatusVenda::Cancelada]] as $n => [$valor, $status]) {
        $venda = Venda::create(['caixa_id' => $caixa->id, 'numero' => $n + 1, 'status' => $status, 'subtotal' => $valor, 'total' => $valor]);
        $venda->pagamentos()->create(['meio_pagamento_id' => $this->dinheiro->id, 'valor' => $valor]);
    }

    Livewire::test(CaixaPdv::class)
        ->assertSee('R$ 87,50')
        ->callAction('fechar', data: ['dinheiro_contado' => '87.00'])
        ->assertHasNoActionErrors()
        ->assertNotified('Caixa fechado')
        ->assertSee('Nenhum caixa aberto')
        ->assertSee('falta de R$ 0,50');

    $caixa->refresh();

    expect($caixa->estaAberto())->toBeFalse()
        ->and($caixa->user_abertura_id)->toBe($this->colaborador->id)
        ->and($caixa->user_fechamento_id)->toBe($this->colaborador->id)
        ->and($caixa->dinheiro_contado)->toBe('87.00')
        ->and((string) $caixa->conferencia()->diferenca)->toBe('-0.50')
        ->and($caixa->movimentos()->pluck('tipo')->sort()->values()->all())->toBe(['sangria', 'suprimento'])
        // o próximo caixa sugere o mesmo fundo
        ->and(app(CaixaService::class)->fundoSugerido())->toBe('100.00');
});

it('não abre sem o meio dinheiro nem dois caixas ao mesmo tempo', function () {
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    $this->actingAs($this->dono);

    Livewire::test(CaixaPdv::class)
        ->callAction('abrir', data: ['fundo_troco' => '100.00'])
        ->assertNotified('Escolha qual meio de pagamento é o dinheiro na Configuração do PDV antes de abrir o caixa.');

    expect(Caixa::count())->toBe(0);

    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);
    $caixas = app(CaixaService::class);
    $caixas->abrir('100.00');

    expect(fn () => $caixas->abrir('50.00'))->toThrow(VendaInvalida::class, 'Já existe um caixa aberto');
});

it('bloqueia valores inválidos, caixa fechado e venda em aberto', function () {
    ligarPdv($this);
    $this->actingAs($this->dono);
    $caixas = app(CaixaService::class);

    expect(fn () => $caixas->abrir('-1'))->toThrow(VendaInvalida::class, 'não podem ser negativos');

    $caixa = $caixas->abrir('100.00');

    expect(fn () => $caixas->movimentar($caixa, CaixaMovimento::SANGRIA, '0'))->toThrow(VendaInvalida::class, 'maior que zero')
        ->and(fn () => $caixas->movimentar($caixa, 'outro', '10'))->toThrow(VendaInvalida::class, 'maior que zero')
        ->and(fn () => $caixas->fechar($caixa, '-1'))->toThrow(VendaInvalida::class, 'não podem ser negativos');

    $aberta = Venda::create(['caixa_id' => $caixa->id, 'numero' => 1, 'status' => StatusVenda::Aberta, 'total' => '3.25']);

    expect(fn () => $caixas->fechar($caixa, '100.00'))->toThrow(VendaInvalida::class, 'venda em aberto');

    $aberta->update(['status' => StatusVenda::Cancelada]);
    $caixas->fechar($caixa, '100.00');

    expect(fn () => $caixas->fechar($caixa, '100.00'))->toThrow(VendaInvalida::class, 'já foi fechado')
        ->and(fn () => $caixas->movimentar($caixa, CaixaMovimento::SUPRIMENTO, '10'))->toThrow(VendaInvalida::class, 'já foi fechado');
});

it('o PDV é outro módulo: seletor Gestão | PDV ao lado da logo só com ele ligado', function () {
    $this->actingAs($this->dono);
    $inicio = Dashboard::getUrl(panel: 'admin');

    // desligado: a marca fica como sempre foi
    $this->get($inicio)->assertOk()
        ->assertSee('olv-marca-sistema', escape: false)
        ->assertDontSee('olv-modulos', escape: false);

    ligarPdv($this);

    $this->get($inicio)->assertOk()
        ->assertSee('olv-modulos', escape: false)
        ->assertSee(VenderPdv::getUrl(panel: 'pdv'))
        // o menu da Gestão não ganha as telas do PDV
        ->assertDontSee(CaixaPdv::getUrl(panel: 'pdv'));

    $this->get(VenderPdv::getUrl(panel: 'pdv'))->assertOk()
        ->assertSee('olv-modulos', escape: false)
        ->assertSee(CaixaPdv::getUrl(panel: 'pdv'))
        ->assertSee($inicio);

    // o colaborador também alterna entre os dois
    $this->actingAs($this->colaborador)->get(VenderPdv::getUrl(panel: 'pdv'))->assertOk();
});

it('o dono corrige a contagem de um caixa fechado, com justificativa, sem mexer no fechamento do dia', function () {
    ligarPdv($this);
    $this->actingAs($this->dono);
    $caixas = app(CaixaService::class);
    $caixa = $caixas->abrir('50.00');
    $caixas->fechar($caixa, '20.00');

    Livewire::test(CaixaPdv::class)
        ->assertSee('falta de R$ 30,00')
        ->callAction(TestAction::make('corrigirContagem')->arguments(['caixa' => $caixa->id]), data: ['dinheiro_contado' => '70', 'justificativa' => ''])
        ->assertHasActionErrors(['justificativa' => 'required']);

    Livewire::test(CaixaPdv::class)
        ->callAction(TestAction::make('corrigirContagem')->arguments(['caixa' => $caixa->id]), data: ['dinheiro_contado' => '50', 'justificativa' => 'o fundo de troco ficou de fora'])
        ->assertHasNoActionErrors()
        ->assertNotified('Contagem corrigida')
        ->assertSee('confere')
        ->assertSee('Contagem corrigida de R$ 20,00 para R$ 50,00');

    expect($caixa->refresh()->dinheiro_contado)->toBe('50.00')
        ->and($caixa->observacoes)->toContain('o fundo de troco ficou de fora')
        ->and(RegistroAtividade::query()->where('modelo', 'Caixa')->where('acao', 'alterou')->where('modelo_id', $caixa->id)->exists())->toBeTrue();
});

it('só o dono corrige a contagem, e só de caixa fechado', function () {
    ligarPdv($this);
    $this->actingAs($this->dono);
    $caixas = app(CaixaService::class);
    $aberto = $caixas->abrir('50.00');

    expect(fn () => $caixas->corrigirContagem($aberto, '50', 'teste'))->toThrow(VendaInvalida::class, 'ainda está aberto');

    $caixas->fechar($aberto, '20.00');
    expect(fn () => $caixas->corrigirContagem($aberto, '50', '  '))->toThrow(VendaInvalida::class, 'justificativa');

    $this->actingAs($this->colaborador);
    expect(fn () => $caixas->corrigirContagem($aberto, '50', 'teste'))->toThrow(VendaInvalida::class, 'Só o dono');

    Livewire::test(CaixaPdv::class)->assertActionHidden(TestAction::make('corrigirContagem')->arguments(['caixa' => $aberto->id]));
});
