<?php

use App\Filament\Pages\ComparativoDias;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\EngenhariaCardapio;
use App\Filament\Pages\ProducaoDoDia;
use App\Filament\Resources\Produtos\Pages\EditProduto;
use App\Filament\Widgets\HojeWidget;
use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Models\User;
use Database\Seeders\CenarioExemploSeeder;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class, CenarioExemploSeeder::class]);
    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
    $this->pao = Produto::query()->create(['nome' => 'Pão de queijo', 'preco_venda' => '6.00', 'cmv_alvo' => '0.30', 'producao_antecipada' => true]);
    $this->pao->custosAdicionais()->create(['descricao' => 'Custo', 'valor' => '2.00']);

    // terça, 24/11/2026
    $this->travelTo('2026-11-24 07:00');

    foreach (['2026-11-17' => '20', '2026-11-10' => '24', '2026-11-03' => '18', '2026-10-27' => '22'] as $data => $quantidade) {
        FechamentoDiario::query()->create(['data' => $data, 'faturamento_total' => '300', 'num_vendas' => 20])
            ->vendas()->create(['produto_id' => $this->pao->id, 'quantidade' => $quantidade]);
    }
});

it('mostra a sugestão de produção do dia', function () {
    // média 21 × 1,10 = 23,1 → 24
    Livewire::test(ProducaoDoDia::class)
        ->assertSee('Terça, 24/11/2026')
        ->assertSee('Pão de queijo')
        ->assertSee('21,0 (4 dias)')
        ->assertSee('17/11');

    Livewire::test(HojeWidget::class)
        ->assertSee('Produzir hoje:')
        ->assertSee('24 × Pão de queijo');
});

it('usa a margem de segurança configurada', function () {
    Configuracao::definir(Configuracao::MARGEM_SEGURANCA_PRODUCAO, '0');

    Livewire::test(HojeWidget::class)->assertSee('21 × Pão de queijo');

    Livewire::test(ConfiguracaoFinanceira::class)
        ->assertFormSet(['margem_seguranca_producao' => '0']);
});

it('avisa quando nenhum produto é produzido antes de abrir', function () {
    $this->pao->update(['producao_antecipada' => false]);

    Livewire::test(ProducaoDoDia::class)->assertSee('Nenhum produto marcado');
    Livewire::test(HojeWidget::class)->assertDontSee('Produzir hoje:');
});

it('marca o produto como produzido antes de abrir na ficha', function () {
    Livewire::test(EditProduto::class, ['record' => $this->cafe->getRouteKey()])
        ->fillForm(['producao_antecipada' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->cafe->fresh()->producao_antecipada)->toBeTrue();
});

it('mostra a curva ABC e a matriz do período', function () {
    $periodo = PeriodoVenda::query()->where('automatico', true)->firstOrFail();
    $periodo->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '300']);

    Livewire::test(EngenhariaCardapio::class)
        ->set('periodo', (string) $periodo->id)
        ->assertSee('Curva ABC por margem')
        ->assertSee('Burro de carga')
        ->assertSee('Quebra-cabeça')
        ->assertSee('Café coado 100 ml')
        ->assertSee('R$ 742,25');
});

it('pede um período quando não há vendas', function () {
    Livewire::test(EngenhariaCardapio::class)
        ->set('periodo', '')
        ->assertSee('Escolha um período com vendas lançadas.');
});

it('compara os dias da semana com o custo fixo do dia', function () {
    Livewire::test(ComparativoDias::class)
        ->assertSee('4 fechamento(s) no período')
        ->assertSee('Terça')
        ->assertSee('R$ 300,00')
        ->assertSee('R$ 15,00')
        // 3.610 ÷ 25 dias abertos em novembro
        ->assertSee('R$ 144,40');
});
