<?php

use App\Filament\Pages\Acompanhamento;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Filament\Resources\FechamentosDiarios\Pages\CreateFechamentoDiario;
use App\Filament\Resources\FechamentosDiarios\Pages\EditFechamentoDiario;
use App\Filament\Resources\FechamentosDiarios\Pages\ListFechamentosDiarios;
use App\Filament\Resources\PeriodosVenda\Pages\EditPeriodoVenda;
use App\Filament\Widgets\AlertasWidget;
use App\Filament\Widgets\HojeWidget;
use App\Filament\Widgets\MesWidget;
use App\Filament\Widgets\RealizadoMetaChart;
use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\MeioPagamento;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Models\User;
use App\Services\IndicesService;
use App\Support\Formato;
use Database\Seeders\CenarioExemploSeeder;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class, CenarioExemploSeeder::class]);
    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
    $this->pix = MeioPagamento::query()->where('nome', 'Pix')->firstOrFail();
    $this->debito = MeioPagamento::query()->where('nome', 'Débito')->firstOrFail();

    // sábado, 07/11/2026 (peso 2)
    $this->travelTo('2026-11-07 18:00');
});

it('abre o sistema no dashboard com o dia de hoje e o botão de fechamento', function () {
    $this->get('/admin')->assertOk()->assertSeeLivewire(HojeWidget::class);

    Livewire::test(HojeWidget::class)
        ->assertSee('Hoje · Sábado, 07/11')
        ->assertSee('Meta do dia')
        ->assertSee('não lançado')
        ->assertSee('Lançar fechamento')
        ->assertSee(FechamentoDiarioResource::getUrl('create', ['data' => '2026-11-07']), escape: false);
});

it('mostra quanto falta e a meta batida depois do fechamento', function () {
    $meta = collect(app(IndicesService::class)->doMes(2026, 11)->metasPorDia)
        ->first(fn ($dia) => $dia['data']->format('Y-m-d') === '2026-11-07')['meta'];

    FechamentoDiario::query()->create(['data' => '2026-11-07', 'faturamento_total' => '100.00']);

    Livewire::test(HojeWidget::class)
        ->assertSee('Falta')
        ->assertSee(Formato::moeda($meta->minus(100)))
        ->assertSee('Editar fechamento');

    FechamentoDiario::query()->whereDate('data', '2026-11-07')->update(['faturamento_total' => '900.00']);

    Livewire::test(HojeWidget::class)
        ->assertSee('Meta batida');
});

it('mostra o mês, o gráfico e os alertas no dashboard', function () {
    FechamentoDiario::query()->create(['data' => '2026-11-03', 'faturamento_total' => '300.00', 'num_vendas' => 20]);

    Livewire::test(MesWidget::class)
        ->assertSee('Novembro/2026 até agora')
        ->assertSee('R$ 300,00')
        ->assertSee('Projeção de fechamento')
        ->assertSee('R$ 15,00')
        ->assertSee('Real do mês');

    Livewire::test(RealizadoMetaChart::class)->assertOk();

    // 01, 04, 05 e 06/11 passaram sem fechamento
    Livewire::test(AlertasWidget::class)
        ->assertSee('4 dia(s) aberto(s) sem fechamento')
        ->assertSee('01/11, 04/11, 05/11, 06/11');

    Livewire::test(Dashboard::class)->assertOk();
});

it('lança o fechamento do dia com meios de pagamento, vendas e sobras', function () {
    $undo = Repeater::fake();

    Livewire::test(CreateFechamentoDiario::class)
        ->assertFormSet(['data' => '2026-11-07'])
        ->fillForm([
            'data' => '2026-11-07',
            'faturamento_total' => '500.00',
            'num_vendas' => 25,
            'horas_abertas' => '8',
            'pagamentos' => [
                ['meio_pagamento_id' => $this->pix->id, 'valor' => '300'],
                ['meio_pagamento_id' => $this->debito->id, 'valor' => null],
            ],
            'vendas' => [['produto_id' => $this->cafe->id, 'quantidade' => '80']],
            'sobras' => [['produto_id' => $this->cafe->id, 'produzido' => '20', 'sobra' => '4', 'destino' => 'descarte']],
        ])
        ->assertSee('Sábado · meta')
        ->assertSee('ticket R$ 20,00')
        ->assertSee('meios somam R$ 300,00 (diferença R$ 200,00)')
        ->call('create')
        ->assertHasNoFormErrors();

    $undo();

    $fechamento = FechamentoDiario::query()->firstOrFail();

    expect($fechamento->pagamentos()->count())->toBe(2)
        ->and($fechamento->pagamentos()->where('meio_pagamento_id', $this->debito->id)->value('valor'))->toEqual(0)
        ->and($fechamento->sobras()->first()->custo_unitario)->toBe('0.775850')
        ->and(PeriodoVenda::query()->where('automatico', true)->first()->vendas()->first()->quantidade)->toBe('80.000');
});

it('bloqueia dois fechamentos no mesmo dia e redireciona o lançamento para a edição', function () {
    $existente = FechamentoDiario::query()->create(['data' => '2026-11-07', 'faturamento_total' => '100.00']);

    Livewire::withQueryParams(['data' => '2026-11-07'])->test(CreateFechamentoDiario::class)
        ->assertRedirect(FechamentoDiarioResource::getUrl('edit', ['record' => $existente]));

    $undo = Repeater::fake();

    Livewire::withQueryParams([])->test(CreateFechamentoDiario::class)
        ->fillForm(['data' => '2026-11-07', 'faturamento_total' => '50', 'pagamentos' => []])
        ->call('create')
        ->assertHasFormErrors(['data']);

    $undo();

    Livewire::test(EditFechamentoDiario::class, ['record' => $existente->getRouteKey()])
        ->assertFormSet(['faturamento_total' => '100.00']);
});

it('lista fechamentos com meta e atingimento', function () {
    FechamentoDiario::query()->create(['data' => '2026-11-03', 'faturamento_total' => '700.00', 'num_vendas' => 35]);

    Livewire::test(ListFechamentosDiarios::class)
        ->assertSee('03/11/2026')
        ->assertSee('Terça')
        ->assertSee('R$ 700,00')
        ->assertSee('R$ 20,00');
});

it('mostra o acompanhamento dia a dia com projeção', function () {
    FechamentoDiario::query()->create(['data' => '2026-11-03', 'faturamento_total' => '300.00']);

    Livewire::test(Acompanhamento::class)
        ->set('mes', '2026-11')
        ->assertSee('Novembro/2026')
        ->assertSee('sem fechamento')
        ->assertSee('R$ 300,00')
        ->assertSee('Projeção de fechamento');
});

it('recalcula os pesos pelas médias reais só com todos os dias de funcionamento', function () {
    Livewire::test(ConfiguracaoFinanceira::class)
        ->callAction('pesosReais')
        ->assertNotified('Faltam fechamentos de: Terça, Quarta, Quinta, Sexta, Sábado, Domingo');

    foreach (['2026-11-03' => 300, '2026-11-04' => 300, '2026-11-05' => 300, '2026-11-06' => 300, '2026-11-07' => 600, '2026-11-01' => 450] as $data => $valor) {
        FechamentoDiario::query()->create(['data' => $data, 'faturamento_total' => $valor]);
    }

    Livewire::test(ConfiguracaoFinanceira::class)
        ->callAction('pesosReais')
        ->assertNotified('Pesos atualizados pelas médias reais')
        ->assertFormSet(['pesos.d6' => '1.60', 'pesos.d2' => '0.80', 'pesos.d0' => '1.20']);

    expect(Configuracao::json(Configuracao::PESOS_DIA)['1'])->toBe('1');
});

it('não deixa editar nem importar CSV no período automático', function () {
    FechamentoDiario::query()->create(['data' => '2026-11-03', 'faturamento_total' => '300.00'])
        ->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '10']);

    $periodo = PeriodoVenda::query()->where('automatico', true)->firstOrFail();

    Livewire::test(EditPeriodoVenda::class, ['record' => $periodo->getRouteKey()])
        ->assertActionHidden('importarCsv')
        ->assertSee('Período automático');
});

it('preenche o faturamento com a soma dos meios sem sobrescrever valor digitado', function () {
    $undo = Repeater::fake();

    Livewire::withQueryParams([])->test(CreateFechamentoDiario::class)
        ->fillForm(['pagamentos' => [
            ['meio_pagamento_id' => $this->pix->id, 'valor' => null],
            ['meio_pagamento_id' => $this->debito->id, 'valor' => null],
        ]])
        ->set('data.pagamentos.0.valor', '120')
        ->set('data.pagamentos.1.valor', '80.50')
        ->assertFormSet(['faturamento_total' => '200.50'])
        ->set('data.faturamento_total', '210')
        ->set('data.pagamentos.1.valor', '90')
        ->assertFormSet(['faturamento_total' => '210']);

    $undo();
});
