<?php

use App\Domain\Vendas\DivisaoConta;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Pdv\Pages\ContaMesaPdv;
use App\Filament\Pdv\Pages\MesasPdv;
use App\Models\Caixa;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Models\User;
use App\Models\Venda;
use App\Services\CaixaService;
use App\Services\FechamentoPdvService;
use App\Services\MesaService;
use App\Services\VendaService;
use App\Support\Perfil;
use Livewire\Livewire;

/** Casos 19.10–19.14: Mesa 7 com 2 cafés (3,25), 2 pães de queijo (4,00) e 1 suco (3,00) = 17,50. */
beforeEach(function () {
    $this->travelTo('2026-12-03 09:00');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
    $this->actingAs($this->dono);

    $this->cafe = Produto::create(['nome' => 'Café coado 100 ml', 'preco_venda' => '3.25', 'cmv_alvo' => '0.30']);
    $this->pao = Produto::create(['nome' => 'Pão de queijo', 'preco_venda' => '4.00', 'cmv_alvo' => '0.30']);
    $this->suco = Produto::create(['nome' => 'Suco 300 ml', 'preco_venda' => '3.00', 'cmv_alvo' => '0.30']);

    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);

    $this->caixa = app(CaixaService::class)->abrir('100.00');
    $this->mesas = app(MesaService::class);
});

function pedidoMesa(object $teste): array
{
    return [
        ['tipo' => 'produto', 'id' => $teste->cafe->id, 'quantidade' => '2', 'desconto' => '', 'observacao' => 'um sem açúcar'],
        ['tipo' => 'produto', 'id' => $teste->pao->id, 'quantidade' => '2', 'desconto' => '', 'observacao' => ''],
        ['tipo' => 'produto', 'id' => $teste->suco->id, 'quantidade' => '1', 'desconto' => '', 'observacao' => ''],
    ];
}

function mesa7(object $teste): Venda
{
    return $teste->mesas->lancar($teste->mesas->abrir($teste->caixa, ' 7 '), pedidoMesa($teste));
}

function pix(object $teste, string $valor): array
{
    return [['meio_pagamento_id' => $teste->pix->id, 'valor' => $valor]];
}

it('abre a mesa, lança aos poucos e divide em partes iguais (19.10)', function () {
    $conta = $this->mesas->abrir($this->caixa, ' 7 ');
    $this->mesas->lancar($conta, array_slice(pedidoMesa($this), 0, 2));
    $this->mesas->lancar($conta, array_slice(pedidoMesa($this), 2));

    expect($conta->mesa)->toBe('7')
        ->and($conta->status)->toBe(StatusVenda::Aberta)
        ->and($conta->total)->toBe('17.50')
        ->and($conta->itens()->pluck('ordem')->all())->toBe([1, 2, 3])
        ->and(DivisaoConta::partesIguais('17.50', 3))->toBe(['5.84', '5.83', '5.83']);

    foreach (['5.84', '5.83'] as $parte) {
        expect($this->mesas->receber($conta, pix($this, $parte), $parte)['quitada'])->toBeFalse();
    }

    ['quitada' => $quitada, 'conta' => $conta] = $this->mesas->receber($conta, pix($this, '5.83'), '5.83');

    expect($quitada)->toBeTrue()
        ->and($conta->status)->toBe(StatusVenda::Paga)
        ->and($conta->pagamentos()->count())->toBe(3)
        ->and($conta->itens()->whereNull('pago_em')->count())->toBe(0);
});

it('divide por itens com o desconto da conta rateado, troco em dinheiro e o resto igual (19.11 e 19.12)', function () {
    $conta = mesa7($this);
    $conta = $this->mesas->definirDesconto($conta, '1.75');
    [$cafes, $paes, $suco] = $conta->itens()->orderBy('ordem')->get()->all();

    expect($conta->total)->toBe('15.75')
        ->and([$cafes->valor, $paes->valor, $suco->valor])->toBe(['5.85', '7.20', '2.70']);

    // A paga os cafés no Pix
    $this->mesas->receber($conta, pix($this, '5.85'), itens: [$cafes->id]);

    // desconto trava depois do primeiro pagamento; item pago não sai nem é pago de novo
    expect(fn () => $this->mesas->definirDesconto($conta, '0'))->toThrow(VendaInvalida::class, 'desconto não pode mais mudar')
        ->and(fn () => $this->mesas->removerItem($cafes->refresh()))->toThrow(VendaInvalida::class, 'já foi pago')
        ->and(fn () => $this->mesas->receber($conta, pix($this, '5.85'), itens: [$cafes->id]))->toThrow(VendaInvalida::class, 'já foi pago');

    // o que falta (9,90) em 2 partes iguais; B paga em dinheiro com nota de 10
    expect(DivisaoConta::partesIguais((string) $conta->refresh()->restante(), 2))->toBe(['4.95', '4.95']);

    ['troco' => $troco] = $this->mesas->receber($conta, [['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '4.95', 'valor_recebido' => '10.00']], '4.95');
    expect((string) $troco)->toBe('5.05');

    expect(fn () => $this->mesas->receber($conta, pix($this, '5.00'), '5.00'))->toThrow(VendaInvalida::class, 'no máximo o que falta (R$ 4.95)');

    ['quitada' => $quitada] = $this->mesas->receber($conta, pix($this, '4.95'));

    expect($quitada)->toBeTrue();

    // fechamento do dia: a mesa é 1 atendimento de 15,75
    app(CaixaService::class)->fechar($this->caixa, '104.95');
    $dia = app(FechamentoPdvService::class)->consolidar('2026-12-03');

    expect((string) $dia->faturamento)->toBe('15.75')
        ->and($dia->numVendas)->toBe(1)
        ->and(array_map('strval', $dia->vendas))->toBe([$this->cafe->id => '2.000', $this->pao->id => '2.000', $this->suco->id => '1.000'])
        // o dinheiro da parte já conta na gaveta
        ->and((string) $this->caixa->conferencia()->esperado)->toBe('104.95');
});

it('transfere e junta mesas (19.13)', function () {
    $sete = mesa7($this);
    $nove = $this->mesas->abrir($this->caixa, '9');
    $this->mesas->lancar($nove, [['tipo' => 'produto', 'id' => $this->suco->id, 'quantidade' => '1', 'desconto' => '', 'observacao' => '']]);
    $this->mesas->receber($nove, pix($this, '1.00'), '1.00');

    expect(fn () => $this->mesas->transferir($sete, '9'))->toThrow(VendaInvalida::class, 'A mesa 9 já está aberta')
        ->and($this->mesas->transferir($sete, 'Varanda 2')->mesa)->toBe('Varanda 2');

    $nove = $this->mesas->juntar($sete->refresh(), $nove);

    expect($nove->total)->toBe('20.50')
        ->and((string) $nove->restante())->toBe('19.50')
        ->and($nove->itens()->count())->toBe(4)
        ->and($sete->refresh()->status)->toBe(StatusVenda::Cancelada)
        ->and($sete->motivo_cancelamento)->toBe('Juntada na mesa 9')
        ->and($this->mesas->abertas()->pluck('mesa')->all())->toBe(['9']);
});

it('não abre duas contas na mesma mesa nem fecha o caixa com mesa aberta (19.14)', function () {
    mesa7($this);

    expect(fn () => $this->mesas->abrir($this->caixa, '7'))->toThrow(VendaInvalida::class, 'A mesa 7 já está aberta')
        ->and(fn () => $this->mesas->abrir($this->caixa, '  '))->toThrow(VendaInvalida::class, 'número da mesa')
        ->and(fn () => app(CaixaService::class)->fechar($this->caixa, '100.00'))->toThrow(VendaInvalida::class, 'venda em aberto');
});

it('o colaborador lança na mesa mas não passa do limite de desconto', function () {
    $this->actingAs($this->colaborador);
    $conta = mesa7($this);

    expect(fn () => $this->mesas->definirDesconto($conta, '5.00'))->toThrow(VendaInvalida::class, 'só o dono')
        ->and($conta->refresh()->desconto)->toBe('0.00')
        ->and($this->mesas->definirDesconto($conta, '1.75')->total)->toBe('15.75');
});

it('remover item não pago refaz o total; cancelar a conta é do dono', function () {
    $conta = mesa7($this);
    $suco = $conta->itens()->where('produto_id', $this->suco->id)->sole();

    expect($this->mesas->removerItem($suco)->total)->toBe('14.50');

    app(VendaService::class)->cancelar($conta, 'Cliente desistiu');

    expect(fn () => $this->mesas->lancar($conta->refresh(), pedidoMesa($this)))->toThrow(VendaInvalida::class, 'não está mais aberta')
        ->and(Caixa::aberto()->vendas()->where('status', StatusVenda::Aberta)->count())->toBe(0);
});

it('pela tela: abre a mesa no mapa, lança, divide por itens e em partes iguais até fechar', function () {
    Livewire::test(MesasPdv::class)
        ->assertSee('Nenhuma mesa aberta')
        ->callAction('abrirMesa', data: ['mesa' => '7'])
        ->assertRedirect(ContaMesaPdv::urlDa(Venda::sole()));

    $conta = Venda::sole();

    $tela = Livewire::test(ContaMesaPdv::class, ['conta' => $conta->id])
        ->assertSee('Mesa 7')
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('adicionar', 'produto', $this->pao->id)
        ->call('adicionar', 'produto', $this->pao->id)
        ->assertSee('Lançar na mesa R$ 14,50')
        ->call('lancar')
        ->assertSet('carrinho', [])
        ->call('adicionar', 'produto', $this->suco->id)
        ->call('lancar')
        ->assertSee('R$ 17,50');

    // as comandas do segundo lançamento saem sozinhas, só com o suco
    $suco = $conta->itens()->where('produto_id', $this->suco->id)->sole();
    expect(json_encode($tela->effects['xjs'] ?? []))->toContain('olv-comandas')->toContain('itens='.$suco->id);

    $cafes = $conta->itens()->where('produto_id', $this->cafe->id)->sole();

    // por itens: os cafés no Pix
    $tela->call('escolherModo', ContaMesaPdv::ITENS)
        ->call('alternarItem', $cafes->id)
        ->assertSee('Receber R$ 6,50')
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->assertNotified('Parte recebida: R$ 6,50')
        ->assertSee('Pago');

    // o resto (11,00) em 2 partes iguais
    $tela->call('escolherModo', ContaMesaPdv::IGUAIS)
        ->assertSee('Partes: R$ 5,50 · R$ 5,50')
        ->call('pagarCom', $this->dinheiro->id)
        ->set("pagamentos.{$this->dinheiro->id}.recebido", '10')
        ->assertSee('R$ 4,50')
        ->call('receber')
        ->assertSet('pessoas', 1)
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->assertNotified('Mesa 7 paga: R$ 17,50')
        ->assertRedirect(MesasPdv::getUrl(panel: 'pdv'));

    expect($conta->refresh()->status)->toBe(StatusVenda::Paga)
        ->and($conta->pagamentos()->count())->toBe(3);

    Livewire::test(MesasPdv::class)->assertSee('Nenhuma mesa aberta');
});

it('pela tela: mapa das mesas abertas, trocar e juntar', function () {
    $sete = mesa7($this);
    $nove = $this->mesas->abrir($this->caixa, '9');
    $this->mesas->receber($sete, pix($this, '2.50'), '2.50');

    Livewire::test(MesasPdv::class)
        ->assertSeeInOrder(['7', 'R$ 17,50', '5 itens', 'Falta', 'R$ 15,00', '9', 'R$ 0,00'])
        ->assertSee('2 mesas abertas');

    Livewire::test(ContaMesaPdv::class, ['conta' => $nove->id])
        ->callAction('transferir', data: ['mesa' => '7'])
        ->assertNotified('A mesa 7 já está aberta.');

    Livewire::test(ContaMesaPdv::class, ['conta' => $nove->id])
        ->callAction('transferir', data: ['mesa' => '10'])
        ->assertNotified('A conta agora é da mesa 10');

    Livewire::test(ContaMesaPdv::class, ['conta' => $nove->id])
        ->callAction('juntar', data: ['destino' => $sete->id])
        ->assertRedirect(ContaMesaPdv::urlDa($sete));

    expect($this->mesas->abertas()->pluck('mesa')->all())->toBe(['7']);
});

it('conta que não está aberta volta para o mapa; desconto só antes de pagar', function () {
    $conta = mesa7($this);

    Livewire::test(ContaMesaPdv::class, ['conta' => $conta->id])
        ->set('tipoDescontoConta', 'percentual')
        ->set('descontoConta', '10')
        ->call('aplicarDesconto')
        ->assertSee('R$ 15,75')
        ->assertSee('Desconto na conta');

    $this->mesas->receber($conta, pix($this, '1.00'), '1.00');

    Livewire::test(ContaMesaPdv::class, ['conta' => $conta->id])->assertDontSee('Desconto na conta');

    $this->mesas->receber($conta->refresh(), pix($this, '14.75'));

    Livewire::test(ContaMesaPdv::class, ['conta' => $conta->id])->assertRedirect(MesasPdv::getUrl(panel: 'pdv'));
});
