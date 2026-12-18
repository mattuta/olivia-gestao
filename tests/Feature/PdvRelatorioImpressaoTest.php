<?php

use App\Domain\Vendas\SetorPreparo;
use App\Filament\Pages\RelatorioPdv;
use App\Filament\Pdv\Pages\CaixaPdv;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Models\Combo;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Models\User;
use App\Models\Venda;
use App\Services\CaixaService;
use App\Services\MesaService;
use App\Services\VendaService;
use App\Support\Perfil;
use Livewire\Livewire;

/** Dia do caso 19.7 (café 3,25 custo 0,7759; pão 4,00 custo 0,80; combo 10,00), vendas às 8h e às 9h. */
beforeEach(function () {
    $this->travelTo('2026-12-02 08:10');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono, 'name' => 'Ana']);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
    $this->actingAs($this->dono);

    $this->cafe = Produto::create(['nome' => 'Café coado 100 ml', 'preco_venda' => '3.25', 'cmv_alvo' => '0.30']);
    $this->pao = Produto::create(['nome' => 'Pão de queijo', 'preco_venda' => '4.00', 'cmv_alvo' => '0.30']);
    foreach ([[$this->cafe, '0.775900'], [$this->pao, '0.800000']] as [$p, $custo]) {
        Produto::whereKey($p->id)->update(['custo_unitario' => $custo, 'custo_incompleto' => false]);
    }
    $this->combo = Combo::create(['nome' => 'Café com pão de queijo', 'preco_venda' => '10.00', 'cmv_alvo' => '0.3000']);
    $this->combo->itens()->create(['produto_id' => $this->pao->id, 'quantidade' => '2', 'ordem' => 1]);
    $this->combo->itens()->create(['produto_id' => $this->cafe->id, 'quantidade' => '1', 'ordem' => 2]);

    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);

    $this->caixa = app(CaixaService::class)->abrir('100.00');
    $vendas = app(VendaService::class);
    $linha = fn (string $tipo, int $id, string $qtd = '1', string $desconto = '', string $obs = '') => ['tipo' => $tipo, 'id' => $id, 'quantidade' => $qtd, 'desconto' => $desconto, 'observacao' => $obs];
    $pedido = [$linha('produto', $this->cafe->id, '1', '', 'sem açúcar'), $linha('produto', $this->pao->id, '2')];

    ['venda' => $this->primeira] = $vendas->registrar($this->caixa, $pedido, '0', [['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '11.25', 'valor_recebido' => '20.00']]);
    $vendas->registrar($this->caixa, $pedido, '0', [['meio_pagamento_id' => $this->pix->id, 'valor' => '11.25']]);
    $this->travelTo('2026-12-02 09:20');
    ['venda' => $this->doCombo] = $vendas->registrar($this->caixa, [$linha('combo', $this->combo->id)], '0', [['meio_pagamento_id' => $this->pix->id, 'valor' => '10.00']]);
    $vendas->registrar($this->caixa, [$linha('produto', $this->pao->id, '1', '4.00')], '0', []);
    ['venda' => $cancelada] = $vendas->registrar($this->caixa, [$linha('produto', $this->cafe->id)], '0', [['meio_pagamento_id' => $this->pix->id, 'valor' => '3.25']]);
    $vendas->cancelar($cancelada, 'Lançado em dobro');
});

it('mostra o CMV praticado e as vendas por hora do período (19.15 e 19.16)', function () {
    Livewire::test(RelatorioPdv::class)
        ->assertSet('inicio', '2026-12-01')
        ->assertSeeInOrder(['A preço de tabela', 'R$ 36,50', 'Descontos', 'R$ 0,00', 'Cortesias', 'R$ 4,00', 'Faturamento (cobrado)', 'R$ 32,50', 'Custo das vendas', 'R$ 7,93', 'CMV a preço de tabela', '21,7%', 'CMV praticado', '24,4%', '+2,7 p.p.'])
        ->assertSeeInOrder(['Pão de queijo', '5', 'R$ 20,00', 'R$ 4,00', 'R$ 16,00', 'R$ 4,00', '20,0%', '25,0%', '+5,0 p.p.'])
        ->assertSeeInOrder(['08h–09h', '2', 'R$ 22,50', 'R$ 11,25', 'R$ 22,50', '09h–10h', '1', 'R$ 10,00', 'R$ 10,00', 'R$ 10,00'])
        ->set('inicio', '2026-12-03')
        ->set('fim', '2026-12-03')
        ->assertSee('Nenhuma venda paga no PDV neste período');
});

it('o relatório é só do dono e só com o PDV ligado', function () {
    $this->get(RelatorioPdv::getUrl(panel: 'admin'))->assertOk()->assertSee('Como usar');

    $this->actingAs($this->colaborador)->get(RelatorioPdv::getUrl(panel: 'admin'))->assertForbidden();

    Configuracao::definir(Configuracao::PDV_ATIVO, '0');
    $this->actingAs($this->dono)->get(RelatorioPdv::getUrl(panel: 'admin'))->assertForbidden();
});

it('imprime o comprovante em 58 mm, com troco e o aviso de não fiscal', function () {
    $this->get(route('pdv.imprimir.comprovante', ['venda' => $this->primeira, 'auto' => 1]))
        ->assertOk()
        ->assertSee('size: 58mm', false)
        ->assertSee('setTimeout(() => window.print()', false)
        ->assertSeeInOrder(['COMPROVANTE Nº 1', '02/12/2026 08:10', '1x Café coado 100 ml', 'R$ 3,25', 'sem açúcar', '2x Pão de queijo', 'R$ 8,00', 'TOTAL', 'R$ 11,25', 'Dinheiro', 'R$ 11,25', 'Recebido', 'R$ 20,00', 'Troco', 'R$ 8,75', 'Atendido por Ana', 'NÃO É DOCUMENTO FISCAL']);
});

it('imprime as comandas de preparo sem preços, uma por setor, com o combo aberto em cada setor', function () {
    $this->cafe->update(['setor_preparo' => SetorPreparo::Barista]);

    $html = $this->actingAs($this->colaborador)
        ->get(route('pdv.imprimir.pedido', ['venda' => $this->doCombo]))
        ->assertOk()
        ->assertSeeInOrder(['COZINHA', 'BALCÃO', 'Pedido nº 3', '2x Pão de queijo', 'combo Café com pão de queijo', 'BARISTA', 'BALCÃO', '1x Café coado 100 ml', 'combo Café com pão de queijo'])
        ->assertDontSee('R$')
        ->assertDontSee('setTimeout(() => window.print()', false)
        ->getContent();

    // duas folhas: a impressora corta entre elas
    expect(substr_count($html, '<main class="folha">'))->toBe(2);
});

it('produto que sai pronto e item avulso não vão para comanda; sem nada a preparar, não imprime', function () {
    $this->cafe->update(['setor_preparo' => SetorPreparo::Nenhum]);
    ['venda' => $venda] = app(VendaService::class)->registrar($this->caixa, [
        ['tipo' => 'produto', 'id' => $this->cafe->id, 'quantidade' => '1', 'desconto' => '', 'observacao' => ''],
        ['tipo' => 'avulso', 'id' => 0, 'quantidade' => '1', 'desconto' => '', 'observacao' => '', 'descricao' => 'Água', 'preco' => '4.00'],
    ], '0', [['meio_pagamento_id' => $this->pix->id, 'valor' => '7.25']]);

    $this->get(route('pdv.imprimir.pedido', ['venda' => $venda, 'auto' => 1]))
        ->assertOk()
        ->assertSee('Nada para a cozinha nem para o barista')
        ->assertDontSee('COZINHA')
        ->assertDontSee('setTimeout(() => window.print()', false);

    $this->get(route('pdv.imprimir.pedido', ['venda' => $this->doCombo, 'auto' => 1]))
        ->assertSee('setTimeout(() => window.print()', false);
});

it('imprime a conta da mesa, só o último lançamento no pedido e a conta dividida', function () {
    $mesas = app(MesaService::class);
    $conta = $mesas->abrir($this->caixa, '7');
    $mesas->lancar($conta, [['tipo' => 'produto', 'id' => $this->cafe->id, 'quantidade' => '2', 'desconto' => '', 'observacao' => '']]);
    $mesas->lancar($conta, [['tipo' => 'produto', 'id' => $this->pao->id, 'quantidade' => '1', 'desconto' => '', 'observacao' => 'quentinho']]);
    $pao = $conta->itens()->where('produto_id', $this->pao->id)->sole();

    $this->get(route('pdv.imprimir.pedido', ['venda' => $conta, 'itens' => $pao->id]))
        ->assertOk()
        ->assertSeeInOrder(['MESA 7', '1x Pão de queijo', 'quentinho'])
        ->assertDontSee('Café coado');

    $mesas->receber($conta, [['meio_pagamento_id' => $this->pix->id, 'valor' => '1.50']], '1.50');

    $this->get(route('pdv.imprimir.conta', ['venda' => $conta, 'pessoas' => 3]))
        ->assertOk()
        ->assertSeeInOrder(['CONTA · MESA 7', '2x Café coado 100 ml', 'R$ 6,50', '1x Pão de queijo', 'R$ 4,00', 'TOTAL', 'R$ 10,50', 'Já pago', 'R$ 1,50', 'FALTA', 'R$ 9,00', 'Dividido por 3', 'Pessoa 1', 'R$ 3,00', 'Pessoa 3', 'R$ 3,00']);
});

it('impressão pede login e o PDV ligado', function () {
    $url = route('pdv.imprimir.comprovante', ['venda' => $this->primeira]);

    auth()->logout();
    $this->get($url)->assertRedirect(filament()->getPanel('pdv')->getLoginUrl());

    Configuracao::definir(Configuracao::PDV_ATIVO, '0');
    $this->actingAs($this->dono)->get($url)->assertForbidden();
    $this->get(route('pdv.imprimir.comprovante', ['venda' => 999]))->assertNotFound();
});

it('os botões de imprimir aparecem depois de receber e na lista do caixa', function () {
    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->assertNotified();

    $nova = Venda::latest('id')->first();

    Livewire::test(CaixaPdv::class)
        ->assertSee(route('pdv.imprimir.comprovante', ['venda' => $nova, 'auto' => 1]), false);
});
