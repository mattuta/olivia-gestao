<?php

use App\Filament\Pdv\Pages\CaixaPdv;
use App\Filament\Resources\FechamentosDiarios\Pages\CreateFechamentoDiario;
use App\Models\Caixa;
use App\Models\Combo;
use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\MeioPagamento;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Models\User;
use App\Services\AcompanhamentoService;
use App\Services\CaixaService;
use App\Services\CmvGeralService;
use App\Services\EstoqueService;
use App\Services\FechamentoPdvService;
use App\Services\VendaService;
use App\Support\Perfil;
use Carbon\CarbonImmutable;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

/** Caso 19.7: café coado (ficha real) 3,25, pão de queijo 4,00, combo 2 pães + 1 café a 10,00. */
beforeEach(function () {
    $this->travelTo('2026-12-02 07:00');
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));

    $this->cafe = Produto::firstWhere('nome', 'Café coado 100 ml');
    $this->cafe->update(['preco_venda' => '3.25']);
    $this->pao = Produto::create(['nome' => 'Pão de queijo', 'preco_venda' => '4.00', 'cmv_alvo' => '0.30']);
    $this->combo = Combo::create(['nome' => 'Café com pão de queijo', 'preco_venda' => '10.00', 'cmv_alvo' => '0.3000']);
    $this->combo->itens()->create(['produto_id' => $this->pao->id, 'quantidade' => '2', 'ordem' => 1]);
    $this->combo->itens()->create(['produto_id' => $this->cafe->id, 'quantidade' => '1', 'ordem' => 2]);

    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
    $this->credito = MeioPagamento::create(['nome' => 'Crédito']);
    $this->debito = MeioPagamento::create(['nome' => 'Débito']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);
});

function linhaPdv(string $tipo, int $id, string $quantidade = '1', string $desconto = ''): array
{
    return ['tipo' => $tipo, 'id' => $id, 'quantidade' => $quantidade, 'desconto' => $desconto, 'observacao' => ''];
}

/** As vendas do caso 19.7 num caixa aberto às 07:00. */
function diaDoCaso197(object $teste): Caixa
{
    $caixa = app(CaixaService::class)->abrir('100.00');
    $vendas = app(VendaService::class);
    $pedido = [linhaPdv('produto', $teste->cafe->id), linhaPdv('produto', $teste->pao->id, '2')];

    $vendas->registrar($caixa, $pedido, '0', [['meio_pagamento_id' => $teste->dinheiro->id, 'valor' => '11.25', 'valor_recebido' => '20.00']]);
    $vendas->registrar($caixa, $pedido, '0', [
        ['meio_pagamento_id' => $teste->pix->id, 'valor' => '5.00'],
        ['meio_pagamento_id' => $teste->dinheiro->id, 'valor' => '6.25', 'valor_recebido' => '10.00'],
    ]);
    $vendas->registrar($caixa, [linhaPdv('combo', $teste->combo->id)], '0', [['meio_pagamento_id' => $teste->credito->id, 'valor' => '10.00']]);
    $vendas->registrar($caixa, [linhaPdv('produto', $teste->pao->id, '1', '4.00')], '0', []);
    ['venda' => $cancelada] = $vendas->registrar($caixa, [linhaPdv('produto', $teste->cafe->id)], '0', [['meio_pagamento_id' => $teste->pix->id, 'valor' => '3.25']]);
    $vendas->cancelar($cancelada, 'Lançado em dobro');

    return $caixa;
}

it('fechar o caixa lança o fechamento do dia (19.7)', function () {
    diaDoCaso197($this);
    $this->travelTo('2026-12-02 15:30');

    Livewire::test(CaixaPdv::class)
        ->callAction('fechar', data: ['dinheiro_contado' => '117.50'])
        ->assertHasNoActionErrors()
        ->assertNotified();

    $fechamento = FechamentoDiario::with(['pagamentos', 'vendas'])->sole();

    expect($fechamento->data->toDateString())->toBe('2026-12-02')
        ->and($fechamento->faturamento_total)->toBe('32.50')
        ->and($fechamento->num_vendas)->toBe(3)
        ->and($fechamento->horas_abertas)->toBe('8.50')
        ->and($fechamento->pagamentos->mapWithKeys(fn ($p) => [$p->meio_pagamento_id => $p->valor])->all())
        ->toEqual([$this->dinheiro->id => '17.50', $this->pix->id => '5.00', $this->credito->id => '10.00', $this->debito->id => '0.00'])
        ->and($fechamento->vendas->mapWithKeys(fn ($v) => [$v->produto_id => $v->quantidade])->all())
        ->toEqual([$this->cafe->id => '3.000', $this->pao->id => '7.000'])
        ->and(Caixa::sole()->fechamento_diario_id)->toBe($fechamento->id)
        ->and(app(FechamentoPdvService::class)->pendentes())->toBe([]);

    // o período automático do mês (mix do CMV geral) recebe as vendas, como no fechamento digitado
    $periodo = PeriodoVenda::where('automatico', true)->sole();

    expect($periodo->vendas()->pluck('quantidade', 'produto_id')->all())->toEqual([$this->cafe->id => '3.000', $this->pao->id => '7.000']);
});

it('o fechamento gerado pelo PDV dá os mesmos índices que o digitado', function () {
    $hoje = CarbonImmutable::parse('2026-12-02 16:00');
    $indices = function () use ($hoje) {
        $periodo = PeriodoVenda::where('automatico', true)->sole();

        return [
            'mes' => app(AcompanhamentoService::class)->doMes(2026, 12, $hoje),
            'cmv' => app(CmvGeralService::class)->doPeriodo($periodo),
            // sem `ordem` (é o id do fechamento, que muda ao recriar)
            'baixas' => array_map(fn (array $eventos) => array_map(fn ($e) => [$e->data, $e->tipo, $e->quantidade, $e->valor, $e->descricao], $eventos), app(EstoqueService::class)->baixas()),
        ];
    };

    $caixa = diaDoCaso197($this);
    $this->travelTo('2026-12-02 15:30');
    app(CaixaService::class)->fechar($caixa, '117.50');
    app(FechamentoPdvService::class)->aoFecharCaixa($caixa);
    $pdv = $indices();

    // apaga e digita o mesmo dia pelo formulário do fechamento
    FechamentoDiario::sole()->delete();
    $undo = Repeater::fake();

    Livewire::test(CreateFechamentoDiario::class)
        ->fillForm([
            'data' => '2026-12-02',
            'faturamento_total' => '32.50',
            'num_vendas' => 3,
            'horas_abertas' => '8.50',
            'observacoes' => 'Lançado pelo PDV ao fechar o caixa.',
            'pagamentos' => [
                ['meio_pagamento_id' => $this->credito->id, 'valor' => '10.00'],
                ['meio_pagamento_id' => $this->debito->id, 'valor' => '0'],
                ['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '17.50'],
                ['meio_pagamento_id' => $this->pix->id, 'valor' => '5.00'],
            ],
            'vendas' => [
                ['produto_id' => $this->cafe->id, 'quantidade' => '3'],
                ['produto_id' => $this->pao->id, 'quantidade' => '7'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undo();

    expect($indices())->toEqual($pdv)
        ->and($pdv['baixas'])->not->toBe([]);
});

it('fechamento digitado antes não é substituído sem confirmar; sobras e observação ficam (19.8)', function () {
    $digitado = FechamentoDiario::create(['data' => '2026-12-02', 'faturamento_total' => '30.00', 'num_vendas' => 4, 'horas_abertas' => '9', 'observacoes' => 'Choveu']);
    $digitado->pagamentos()->create(['meio_pagamento_id' => $this->pix->id, 'valor' => '30.00']);
    $digitado->sobras()->create(['produto_id' => $this->pao->id, 'produzido' => '20', 'sobra' => '2', 'destino' => 'descarte']);

    diaDoCaso197($this);

    Livewire::test(CaixaPdv::class)
        ->callAction('fechar', data: ['dinheiro_contado' => '117.50'])
        ->assertSee('Fechamento de 02/12/2026 a decidir');

    expect($digitado->refresh()->faturamento_total)->toBe('30.00')
        ->and(app(FechamentoPdvService::class)->pendentes())->toBe(['2026-12-02'])
        ->and(collect(app(FechamentoPdvService::class)->diferencas('2026-12-02'))->pluck('campo')->all())
        ->toContain('Faturamento', 'Atendimentos', 'Dinheiro', 'Pix', 'Crédito', 'Vendido: Café coado 100 ml', 'Vendido: Pão de queijo');

    Livewire::test(CaixaPdv::class)
        ->callAction(TestAction::make('atualizarFechamento')->arguments(['data' => '2026-12-02']))
        ->assertNotified('Fechamento atualizado: R$ 32,50')
        ->assertDontSee('a decidir');

    $digitado->refresh();

    expect($digitado->faturamento_total)->toBe('32.50')
        ->and($digitado->num_vendas)->toBe(3)
        ->and($digitado->horas_abertas)->toBe('9.00')
        ->and($digitado->observacoes)->toBe('Choveu')
        ->and($digitado->sobras()->count())->toBe(1)
        ->and($digitado->vendas()->count())->toBe(2)
        ->and(FechamentoDiario::count())->toBe(1);
});

it('pode manter o fechamento digitado', function () {
    FechamentoDiario::create(['data' => '2026-12-02', 'faturamento_total' => '30.00']);
    $caixa = diaDoCaso197($this);
    app(CaixaService::class)->fechar($caixa, '117.50');
    app(FechamentoPdvService::class)->aoFecharCaixa($caixa);

    Livewire::test(CaixaPdv::class)
        ->callAction(TestAction::make('manterFechamento')->arguments(['data' => '2026-12-02']))
        ->assertNotified('Fechamento mantido');

    expect(FechamentoDiario::sole()->faturamento_total)->toBe('30.00')
        ->and(app(FechamentoPdvService::class)->pendentes())->toBe([]);
});

it('segundo caixa do dia atualiza direto o que o PDV lançou; se alguém mexeu, pergunta', function () {
    $servico = app(FechamentoPdvService::class);
    $caixas = app(CaixaService::class);
    $vendas = app(VendaService::class);
    $cafe = fn (Caixa $caixa) => $vendas->registrar($caixa, [linhaPdv('produto', $this->cafe->id)], '0', [['meio_pagamento_id' => $this->pix->id, 'valor' => '3.25']]);

    $manha = $caixas->abrir('100.00');
    $cafe($manha);
    $caixas->fechar($manha, '100.00');
    expect($servico->aoFecharCaixa($manha)['pendente'])->toBeFalse();

    $tarde = $caixas->abrir('100.00');
    $cafe($tarde);
    $caixas->fechar($tarde, '100.00');

    expect($servico->aoFecharCaixa($tarde)['pendente'])->toBeFalse()
        ->and(FechamentoDiario::sole()->faturamento_total)->toBe('6.50');

    // alguém corrigiu o fechamento à mão: o terceiro caixa não sobrescreve sem confirmar
    FechamentoDiario::sole()->update(['num_vendas' => 5]);
    $noite = $caixas->abrir('100.00');
    $cafe($noite);
    $caixas->fechar($noite, '100.00');

    expect($servico->aoFecharCaixa($noite)['pendente'])->toBeTrue()
        ->and(FechamentoDiario::sole()->faturamento_total)->toBe('6.50');
});

it('fechamento excluído depois não volta a perguntar', function () {
    $caixa = diaDoCaso197($this);
    app(CaixaService::class)->fechar($caixa, '117.50');
    app(FechamentoPdvService::class)->aoFecharCaixa($caixa);

    FechamentoDiario::sole()->delete();

    expect($caixa->refresh()->fechamento_diario_id)->toBeNull()
        ->and(app(FechamentoPdvService::class)->pendentes())->toBe([]);
});
