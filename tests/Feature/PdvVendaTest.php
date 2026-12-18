<?php

use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Filament\Pdv\Pages\CaixaPdv;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Models\Caixa;
use App\Models\Combo;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Models\User;
use App\Models\Venda;
use App\Services\CaixaService;
use App\Services\FechamentoPdvService;
use App\Services\MesaService;
use App\Services\RelatorioPdvService;
use App\Services\VendaService;
use App\Support\Perfil;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/** Casos 19.x: café 3,25 (custo 0,7759), pão de queijo 4,00 (custo 0,80), suco 3,00; combo 2 pães + 1 café a 10,00. */
beforeEach(function () {
    $this->travelTo('2026-12-02 08:00');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
    $this->actingAs($this->dono);

    $produto = fn (string $nome, string $preco, string $categoria) => Produto::create(['nome' => $nome, 'categoria' => $categoria, 'preco_venda' => $preco, 'cmv_alvo' => '0.30']);

    $this->cafe = $produto('Café coado 100 ml', '3.25', 'Bebidas quentes');
    $this->pao = $produto('Pão de queijo', '4.00', 'Salgados');
    $this->suco = $produto('Suco 300 ml', '3.00', 'Bebidas frias');

    // custo da ficha (cache) sem montar a receita; depois de criar todos (criar produto recalcula os outros)
    foreach ([[$this->cafe, '0.775900'], [$this->pao, '0.800000'], [$this->suco, '1.200000']] as [$p, $custo]) {
        Produto::whereKey($p->id)->update(['custo_unitario' => $custo, 'custo_incompleto' => false]);
    }

    $this->combo = Combo::create(['nome' => 'Café com pão de queijo', 'preco_venda' => '10.00', 'cmv_alvo' => '0.3000']);
    $this->combo->itens()->create(['produto_id' => $this->pao->id, 'quantidade' => '2', 'ordem' => 1]);
    $this->combo->itens()->create(['produto_id' => $this->cafe->id, 'quantidade' => '1', 'ordem' => 2]);

    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
    $this->credito = MeioPagamento::create(['nome' => 'Crédito']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);

    $this->caixa = app(CaixaService::class)->abrir('100.00');
});

function itemPdv(string $tipo, int $id, string $quantidade = '1', string $desconto = ''): array
{
    return ['tipo' => $tipo, 'id' => $id, 'quantidade' => $quantidade, 'desconto' => $desconto, 'observacao' => ''];
}

it('vende pela tela com troco em dinheiro (19.1)', function () {
    Livewire::test(VenderPdv::class)
        ->assertSee(['Café coado 100 ml', 'R$ 3,25', 'Combos', 'Salgados'])
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('adicionar', 'produto', $this->pao->id)
        ->call('adicionar', 'produto', $this->pao->id)
        ->assertSet('carrinho.1.quantidade', '2')
        ->assertSee('Receber R$ 11,25')
        ->call('pagarCom', $this->dinheiro->id)
        ->assertSet("pagamentos.{$this->dinheiro->id}.valor", '11.25')
        ->set("pagamentos.{$this->dinheiro->id}.recebido", '20')
        ->assertSee('Troco')
        ->assertSee('R$ 8,75')
        ->call('receber')
        ->assertNotified()
        ->assertSet('carrinho', []);

    $venda = Venda::with(['itens', 'pagamentos'])->sole();

    expect($venda->status)->toBe(StatusVenda::Paga)
        ->and($venda->numero)->toBe(1)
        ->and($venda->total)->toBe('11.25')
        ->and($venda->user_id)->toBe($this->dono->id)
        ->and($venda->itens->pluck('custo_unitario')->all())->toBe(['0.775900', '0.800000'])
        ->and($venda->itens->pluck('valor')->all())->toBe(['3.25', '8.00'])
        ->and($venda->pagamentos->sole()->only(['meio_pagamento_id', 'valor', 'valor_recebido']))
        ->toBe(['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '11.25', 'valor_recebido' => '20.00']);
});

it('divide o pagamento e só deixa receber quando bate (19.2)', function () {
    $vendas = app(VendaService::class);
    $carrinho = [itemPdv('produto', $this->cafe->id), itemPdv('produto', $this->pao->id, '2')];

    ['troco' => $troco] = $vendas->registrar($this->caixa, $carrinho, '0', [
        ['meio_pagamento_id' => $this->pix->id, 'valor' => '5.00'],
        ['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '6.25', 'valor_recebido' => '10.00'],
    ]);

    expect((string) $troco)->toBe('3.75');
    expect(fn () => $vendas->registrar($this->caixa, $carrinho, '0', [
        ['meio_pagamento_id' => $this->pix->id, 'valor' => '5.00'],
        ['meio_pagamento_id' => $this->credito->id, 'valor' => '6.00'],
    ]))->toThrow(VendaInvalida::class, 'não batem');

    Livewire::test(VenderPdv::class)
        ->set('carrinho', $carrinho)
        ->call('pagarCom', $this->pix->id)
        ->set("pagamentos.{$this->pix->id}.valor", '5.00')
        ->assertSee('Falta R$ 6,25')
        ->call('pagarCom', $this->credito->id)
        ->assertSet("pagamentos.{$this->credito->id}.valor", '6.25')
        ->assertDontSee('Falta');
});

it('rateia o desconto da venda em % pelos itens (19.3)', function () {
    Livewire::test(VenderPdv::class)
        ->set('carrinho', [itemPdv('produto', $this->cafe->id), itemPdv('produto', $this->pao->id, '2'), itemPdv('produto', $this->suco->id)])
        ->set('tipoDescontoVenda', 'percentual')
        ->set('descontoVenda', '10')
        ->assertSee('Receber R$ 12,82')
        ->call('pagarCom', $this->pix->id)
        ->call('receber');

    $venda = Venda::with('itens')->sole();

    expect($venda->desconto)->toBe('1.43')
        ->and($venda->total)->toBe('12.82')
        ->and($venda->itens->pluck('desconto_rateado')->all())->toBe(['0.33', '0.80', '0.30']);
});

it('grava o combo com o custo e a composição do momento (19.4)', function () {
    ['venda' => $venda] = app(VendaService::class)->registrar($this->caixa, [itemPdv('combo', $this->combo->id)], '0', [
        ['meio_pagamento_id' => $this->credito->id, 'valor' => '10.00'],
    ]);

    $linha = $venda->itens->sole();

    expect($linha->combo_id)->toBe($this->combo->id)
        ->and($linha->produto_id)->toBeNull()
        ->and($linha->custo_unitario)->toBe('2.375900')
        ->and($linha->composicao)->toBe([
            ['produto_id' => $this->pao->id, 'quantidade' => '2.000'],
            ['produto_id' => $this->cafe->id, 'quantidade' => '1.000'],
        ]);
});

it('cortesia: o colaborador não pode, o dono registra sem pagamento (19.5)', function () {
    $this->actingAs($this->colaborador);

    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->pao->id)
        ->call('cortesia', 0)
        ->assertSee('Registrar cortesia')
        ->assertSee('só o dono pode dar')
        ->call('receber')
        ->assertNotified('Desconto acima de 10,0% da venda: só o dono pode dar.');

    expect(Venda::count())->toBe(0);

    // dentro do limite (10%), o colaborador dá desconto
    app(VendaService::class)->registrar($this->caixa, [itemPdv('produto', $this->pao->id, '1', '0.40')], '0', [
        ['meio_pagamento_id' => $this->pix->id, 'valor' => '3.60'],
    ]);

    $this->actingAs($this->dono);

    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->pao->id)
        ->call('cortesia', 0)
        ->call('receber')
        ->assertNotified();

    $cortesia = Venda::with(['itens', 'pagamentos'])->latest('id')->first();

    expect($cortesia->total)->toBe('0.00')
        ->and($cortesia->pagamentos)->toHaveCount(0)
        ->and($cortesia->itens->sole()->desconto)->toBe('4.00')
        ->and(Venda::pluck('numero')->all())->toBe([1, 2]);
});

it('usa o preço do cadastro e recusa item inativo', function () {
    $vendas = app(VendaService::class);
    Produto::whereKey($this->cafe->id)->update(['preco_venda' => '3.50']);

    expect((string) $vendas->calcular([itemPdv('produto', $this->cafe->id)])->total)->toBe('3.50');

    Produto::whereKey($this->cafe->id)->update(['ativo' => false]);

    expect(fn () => $vendas->calcular([itemPdv('produto', $this->cafe->id)]))->toThrow(VendaInvalida::class, 'não está mais à venda');

    Livewire::test(VenderPdv::class)
        ->set('carrinho', [itemPdv('produto', $this->cafe->id)])
        ->assertSee('Item indisponível')
        ->assertSee('não está mais à venda');
});

it('numera as vendas por dia', function () {
    $vendas = app(VendaService::class);
    $pagar = fn (string $valor) => [['meio_pagamento_id' => $this->pix->id, 'valor' => $valor]];

    $vendas->registrar($this->caixa, [itemPdv('produto', $this->cafe->id)], '0', $pagar('3.25'));
    $vendas->registrar($this->caixa, [itemPdv('produto', $this->cafe->id)], '0', $pagar('3.25'));
    $this->travelTo('2026-12-03 08:00');
    ['venda' => $amanha] = $vendas->registrar($this->caixa, [itemPdv('produto', $this->cafe->id)], '0', $pagar('3.25'));

    expect($amanha->numero)->toBe(1);
});

it('só o dono cancela, com motivo e com o caixa aberto', function () {
    $vendas = app(VendaService::class);
    ['venda' => $venda] = $vendas->registrar($this->caixa, [itemPdv('produto', $this->cafe->id)], '0', [
        ['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '3.25'],
    ]);

    $this->actingAs($this->colaborador);
    expect(fn () => $vendas->cancelar($venda, 'erro'))->toThrow(VendaInvalida::class, 'Só o dono');
    Livewire::test(CaixaPdv::class)
        ->assertSee('Vendas deste caixa')
        ->assertActionHidden(TestAction::make('cancelar')->arguments(['venda' => $venda->id]));

    $this->actingAs($this->dono);
    expect(fn () => $vendas->cancelar($venda, ' '))->toThrow(VendaInvalida::class, 'motivo');

    Livewire::test(CaixaPdv::class)
        ->callAction(TestAction::make('cancelar')->arguments(['venda' => $venda->id]), data: ['motivo' => 'Lançado em dobro'])
        ->assertHasNoActionErrors()
        ->assertNotified('Venda cancelada');

    $venda->refresh();

    expect($venda->status)->toBe(StatusVenda::Cancelada)
        ->and($venda->motivo_cancelamento)->toBe('Lançado em dobro')
        ->and($venda->cancelada_por_id)->toBe($this->dono->id)
        // cancelada não conta no dinheiro da gaveta
        ->and((string) $this->caixa->conferencia()->esperado)->toBe('100.00');

    expect(fn () => $vendas->cancelar($venda, 'de novo'))->toThrow(VendaInvalida::class, 'já foi cancelada');

    ['venda' => $outra] = $vendas->registrar($this->caixa, [itemPdv('produto', $this->cafe->id)], '0', [
        ['meio_pagamento_id' => $this->pix->id, 'valor' => '3.25'],
    ]);
    app(CaixaService::class)->fechar($this->caixa, '100.00');

    expect(fn () => $vendas->cancelar($outra, 'erro'))->toThrow(VendaInvalida::class, 'já foi fechado');
});

it('sem caixa aberto, mostra o aviso e não grava venda', function () {
    app(CaixaService::class)->fechar($this->caixa, '100.00');

    Livewire::test(VenderPdv::class)
        ->assertSee('O caixa está fechado')
        ->set('carrinho', [itemPdv('produto', $this->cafe->id)])
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->assertNotified('Não há caixa aberto.');

    expect(Venda::count())->toBe(0)
        ->and(Caixa::aberto())->toBeNull();
});

it('desligado, a tela de venda é bloqueada', function () {
    Configuracao::definir(Configuracao::PDV_ATIVO, '0');

    $this->get(VenderPdv::getUrl(panel: 'pdv'))->assertForbidden();
    $this->actingAs($this->colaborador)->get(VenderPdv::getUrl(panel: 'pdv'))->assertForbidden();
});

it('toque repetido no Receber depois da venda não grava outra', function () {
    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->call('receber');

    expect(Venda::count())->toBe(1);
});

it('vende item avulso: descrição e preço digitados, sem custo e fora das vendas por produto', function () {
    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->set('avulsoAberto', true)
        ->set('avulsoDescricao', '  Água   sem gás ')
        ->set('avulsoPreco', '4,50')
        ->call('adicionarAvulso')
        ->assertSet('avulsoAberto', false)
        ->assertSet('carrinho.1.descricao', 'Água sem gás')
        ->assertSee(['Água sem gás', 'Avulso', 'Receber R$ 7,75'])
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->assertSet('carrinho', []);

    $avulso = Venda::with('itens')->sole()->itens->firstWhere('produto_id', null);

    expect($avulso->only(['combo_id', 'descricao', 'preco_unitario', 'valor', 'custo_unitario']))
        ->toBe(['combo_id' => null, 'descricao' => 'Água sem gás', 'preco_unitario' => '4.50', 'valor' => '4.50', 'custo_unitario' => null])
        ->and($avulso->nome())->toBe('Água sem gás')
        ->and(Venda::sole()->total)->toBe('7.75');

    app(CaixaService::class)->fechar($this->caixa, '100.00');
    $dia = app(FechamentoPdvService::class)->consolidar('2026-12-02');

    expect((string) $dia->faturamento)->toBe('7.75')
        ->and(array_map('strval', $dia->vendas))->toBe([$this->cafe->id => '1.000']);

    $cmv = app(RelatorioPdvService::class)->cmvPraticado('2026-12-02', '2026-12-02');
    expect($cmv->semCusto)->toBe(['Itens avulsos (sem ficha)']);
});

it('item avulso sem descrição ou sem preço não entra no pedido', function () {
    Livewire::test(VenderPdv::class)
        ->set('avulsoDescricao', 'Encomenda')
        ->set('avulsoPreco', '0')
        ->call('adicionarAvulso')
        ->assertNotified()
        ->assertSet('carrinho', [])
        ->set('avulsoDescricao', '')
        ->set('avulsoPreco', '5')
        ->call('adicionarAvulso')
        ->assertSet('carrinho', []);

    expect(fn () => app(VendaService::class)->calcular([['tipo' => 'avulso', 'id' => 0, 'quantidade' => '1', 'desconto' => '', 'observacao' => '', 'descricao' => 'X', 'preco' => '-1']]))
        ->toThrow(VendaInvalida::class);
});

it('item avulso na conta da mesa', function () {
    $conta = app(MesaService::class)->abrir($this->caixa, '7');
    app(MesaService::class)->lancar($conta, [['tipo' => 'avulso', 'id' => 0, 'quantidade' => '2', 'desconto' => '', 'observacao' => '', 'descricao' => 'Vela de aniversário', 'preco' => '1.50']]);

    expect($conta->refresh()->total)->toBe('3.00')
        ->and($conta->itens->sole()->nome())->toBe('Vela de aniversário');
});

it('dividir pagamento abre os meios vazios e combina dinheiro + outro meio', function () {
    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->pao->id)
        ->call('adicionar', 'produto', $this->pao->id)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('alternarDividir')
        ->assertSet('dividir', true)
        ->assertSet("pagamentos.{$this->credito->id}.valor", '')
        ->assertSee('Um meio só')
        ->set("pagamentos.{$this->dinheiro->id}.valor", '5')
        ->set("pagamentos.{$this->dinheiro->id}.recebido", '10')
        ->assertSee('Falta R$ 6,25')
        ->call('pagarCom', $this->credito->id)
        ->assertSet("pagamentos.{$this->credito->id}.valor", '6.25')
        ->assertSee('R$ 5,00')
        ->call('receber')
        ->assertSet('carrinho', [])
        ->assertSet('dividir', false);

    $pagamentos = Venda::with('pagamentos')->sole()->pagamentos->sortBy('meio_pagamento_id')->values();

    expect($pagamentos->map->only(['meio_pagamento_id', 'valor', 'valor_recebido'])->all())->toBe([
        ['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '5.00', 'valor_recebido' => '10.00'],
        ['meio_pagamento_id' => $this->credito->id, 'valor' => '6.25', 'valor_recebido' => null],
    ]);
});

it('mudar o pedido desliga o pagamento dividido', function () {
    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('alternarDividir')
        ->call('adicionar', 'produto', $this->pao->id)
        ->assertSet('dividir', false)
        ->assertSet('pagamentos', []);
});

it('ao receber, abre a impressão das comandas sozinha', function () {
    Livewire::test(VenderPdv::class)
        ->call('adicionar', 'produto', $this->cafe->id)
        ->call('pagarCom', $this->pix->id)
        ->call('receber')
        ->assertSet('carrinho', [])
        ->tap(fn ($tela) => expect(json_encode($tela->effects['xjs'] ?? []))->toContain('olv-comandas')->toContain('auto=1'));
});
