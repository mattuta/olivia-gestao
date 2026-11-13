<?php

use App\Filament\Pages\PainelCmv;
use App\Filament\Pages\Simulador;
use App\Filament\Resources\PeriodosVenda\Pages\CreatePeriodoVenda;
use App\Filament\Resources\PeriodosVenda\Pages\EditPeriodoVenda;
use App\Filament\Resources\PeriodosVenda\Pages\ListPeriodosVenda;
use App\Models\Insumo;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Models\User;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);

    $this->teste = Produto::query()->create(['nome' => 'Produto teste', 'preco_venda' => '5.00', 'cmv_alvo' => '0.30']);
    $this->teste->custosAdicionais()->create(['descricao' => 'Custo fixo', 'valor' => '1.50']);
    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
});

function periodoCom41(): PeriodoVenda
{
    $periodo = PeriodoVenda::query()->create(['nome' => 'Novembro/2026', 'data_inicio' => '2026-11-01', 'data_fim' => '2026-11-30']);
    $periodo->vendas()->create(['produto_id' => Produto::firstWhere('nome', 'Café coado 100 ml')->id, 'quantidade' => '100']);
    $periodo->vendas()->create(['produto_id' => Produto::firstWhere('nome', 'Produto teste')->id, 'quantidade' => '50']);

    return $periodo;
}

it('cria período com vendas e mostra a prévia do CMV geral (caso 4.1)', function () {
    $undo = Repeater::fake();

    Livewire::test(CreatePeriodoVenda::class)
        ->fillForm([
            'nome' => 'Novembro/2026',
            'data_inicio' => '2026-11-01',
            'data_fim' => '2026-11-30',
            'vendas' => [
                ['produto_id' => $this->cafe->id, 'quantidade' => '100'],
                ['produto_id' => $this->teste->id, 'quantidade' => '50'],
            ],
        ])
        ->assertSee('Faturamento: R$ 575,00 · Custo: R$ 152,59 · CMV geral: 26,5%')
        ->call('create')
        ->assertHasNoFormErrors();

    $undo();

    expect(PeriodoVenda::first()->vendas()->count())->toBe(2);
});

it('lista períodos com faturamento e CMV geral', function () {
    periodoCom41();

    Livewire::test(ListPeriodosVenda::class)
        ->assertOk()
        ->assertSee('R$ 575,00')
        ->assertSee('26,5%');
});

it('importa CSV pela ação da edição', function () {
    $periodo = PeriodoVenda::query()->create(['nome' => 'Dezembro', 'data_inicio' => '2026-12-01', 'data_fim' => '2026-12-31']);

    Livewire::test(EditPeriodoVenda::class, ['record' => $periodo->getRouteKey()])
        ->callAction('importarCsv', ['conteudo' => "produto;quantidade\nCafé coado 100 ml;100\nProduto teste;50"])
        ->assertNotified('2 produto(s) importado(s)');

    expect($periodo->vendas()->count())->toBe(2);
});

it('mostra o painel de CMV com rankings e média do cardápio', function () {
    $periodo = periodoCom41();

    Livewire::test(PainelCmv::class, ['periodo' => (string) $periodo->id])
        ->assertOk()
        ->assertSee('26,5%')
        ->assertSee('R$ 575,00')
        ->assertSee('R$ 152,59')
        ->assertSee('Ranking por margem total')
        ->assertSee('26,9%') // média simples: (23,87% + 30%) ÷ 2
        ->assertSee('não é ponderado');
});

it('abre o painel sem períodos', function () {
    Livewire::test(PainelCmv::class)->assertOk()->assertSee('Nenhum período selecionado');
});

it('simula +100% no café sem gravar', function () {
    $periodo = periodoCom41();
    $cafe = Insumo::query()->firstWhere('nome', 'Café Estrada Real');

    Livewire::test(Simulador::class)
        ->set('insumo', (string) $cafe->id)
        ->set('variacao', '100')
        ->set('periodo', (string) $periodo->id)
        ->assertOk()
        ->assertSee('Café coado 100 ml')
        ->assertSee('R$ 0,7759')
        ->assertSee('R$ 1,1057')
        ->assertSee('acima do alvo')
        ->assertDontSee('Produto teste')
        ->assertSee('32,3%'); // 185,57 ÷ 575

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.043980');
});

it('recusa variação abaixo de −100%', function () {
    $cafe = Insumo::query()->firstWhere('nome', 'Café Estrada Real');

    Livewire::test(Simulador::class)
        ->set('insumo', (string) $cafe->id)
        ->set('variacao', '-150')
        ->assertSee('não pode deixar o custo negativo');
});
