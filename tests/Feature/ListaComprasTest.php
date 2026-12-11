<?php

use App\Filament\Pages\ListaCompras;
use App\Models\FechamentoDiario;
use App\Models\Insumo;
use App\Models\MovimentoEstoque;
use App\Models\Produto;
use App\Models\User;
use App\Support\Perfil;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-16 10:00');
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));
    $this->cafe = Produto::firstWhere('nome', 'Café coado 100 ml');

    // 20 + 30 cafés em 2 fechamentos → 25 por dia
    FechamentoDiario::query()->create(['data' => '2026-12-14', 'faturamento_total' => '65'])->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '20']);
    FechamentoDiario::query()->create(['data' => '2026-12-15', 'faturamento_total' => '97.5'])->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '30']);
    // fora dos 28 dias
    FechamentoDiario::query()->create(['data' => '2026-11-10', 'faturamento_total' => '1000'])->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '300']);
});

it('sugere pela média, explode as fichas e converte em embalagens com custo (caso 17.2)', function () {
    Livewire::test(ListaCompras::class)
        ->assertSet('fechamentos', 2)
        // 25 × 7 = 175 cafés → 175 × 7,5 g = 1312,5 g de café → 3 pacotes de 500 g (sobram 187,5 g)
        ->assertSet("quantidades.{$this->cafe->id}", '175')
        ->assertSee('1.312,5 g')
        ->assertSee('3 × Pacote de 500 g')
        ->assertSee('187,5 g')
        ->assertSee('R$ 65,97')
        ->assertSee('Lista de compras — 16/12/2026 (7 dias)');
});

it('muda os dias, edita a quantidade, zera e desconta o estoque', function () {
    $cafeInsumo = Insumo::firstWhere('nome', 'Café Estrada Real');
    MovimentoEstoque::query()->create(['insumo_id' => $cafeInsumo->id, 'data' => '2026-12-15', 'tipo' => 'entrada', 'quantidade' => '1500', 'motivo' => 'correcao']);

    Livewire::test(ListaCompras::class)
        ->set('dias', 14)
        ->assertSet("quantidades.{$this->cafe->id}", '350')
        ->set("quantidades.{$this->cafe->id}", '100')
        // 750 g → 2 pacotes
        ->assertSee('2 × Pacote de 500 g')
        ->set('descontarEstoque', true)
        // saldo esperado: compra de 1500 g + entrada de 1500 g − baixa de 350 cafés vendidos (2625 g) = 375 g → faltam 375 g → 1 pacote
        ->assertSee('375 g')
        ->assertSee('1 × Pacote de 500 g')
        ->call('zerar')
        ->assertSee('Nada a comprar');
});

it('o colaborador usa a lista sem ver custos', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    Livewire::test(ListaCompras::class)
        ->assertSee('3 × Pacote de 500 g')
        ->assertDontSee('Custo estimado')
        ->assertDontSee('R$ 65,97');
});
