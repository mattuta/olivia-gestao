<?php

use App\Filament\Pages\AtualizarPrecos;
use App\Filament\Resources\Produtos\Pages\EditProduto;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Models\User;
use App\Services\CustoInsumoService;
use App\Support\Perfil;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));

    $this->cafe = Insumo::firstWhere('nome', 'Café Estrada Real');
    $this->copo = Insumo::firstWhere('nome', 'Copo de papel');

    $this->fermento = Insumo::query()->create([
        'nome' => 'Fermento seco',
        'categoria_insumo_id' => CategoriaInsumo::query()->firstOrCreate(['nome' => 'Ingrediente'])->id,
        'unidade_base' => 'g',
    ]);
    $this->pacoteFermento = $this->fermento->embalagens()->create(['nome' => 'Pacote', 'quantidade_contida' => '500', 'unidade_contida' => 'g', 'padrao_compra' => true])->fresh();

    // Massa (1 kg) com 14 g de fermento; o pão usa 100 g da massa
    $this->massa = Preparacao::query()->create(['nome' => 'Massa teste', 'rendimento_qtd' => '1', 'rendimento_unidade' => 'kg']);
    $this->massa->componentes()->create(['item_type' => 'insumo', 'item_id' => $this->fermento->id, 'quantidade' => '14', 'unidade' => 'g']);
    $this->pao = Produto::query()->create(['nome' => 'Pão teste', 'rendimento' => '1', 'preco_venda' => '10', 'cmv_alvo' => '0.3']);
    $this->pao->componentes()->create(['item_type' => 'preparacao', 'item_id' => $this->massa->id, 'quantidade' => '100', 'unidade' => 'g']);
});

it('o custo projetado entra nas fichas até a primeira compra (caso 22.1)', function () {
    expect($this->pao->fresh()->custo_incompleto)->toBeTrue();

    app(CustoInsumoService::class)->definirCustoProjetado($this->fermento, $this->pacoteFermento, '21.43');

    $fermento = $this->fermento->fresh();
    expect((string) $fermento->custo_unitario_atual)->toBe('0.042860')
        ->and($fermento->usaCustoProjetado())->toBeTrue()
        // 14 g × 0,04286 = 0,60004 por kg de massa → 100 g = 0,060004
        ->and((string) $this->massa->fresh()->custo_lote)->toBe('0.600040')
        ->and((string) $this->pao->fresh()->custo_unitario)->toBe('0.060004')
        ->and($this->pao->fresh()->custo_incompleto)->toBeFalse();

    // A primeira compra substitui a projeção: Pacote a 25,00 → 0,05/g
    Compra::query()->create(['data' => today()])->itens()->create([
        'insumo_id' => $this->fermento->id, 'embalagem_id' => $this->pacoteFermento->id, 'qtd_embalagens' => '1', 'preco_total' => '25.00',
    ]);
    expect((string) $this->fermento->fresh()->custo_unitario_atual)->toBe('0.050000')
        ->and($this->fermento->fresh()->usaCustoProjetado())->toBeFalse();
});

it('tirar a projeção volta a custo incompleto (caso 22.1)', function () {
    $servico = app(CustoInsumoService::class);
    $servico->definirCustoProjetado($this->fermento, $this->pacoteFermento, '21.43');
    $servico->definirCustoProjetado($this->fermento->fresh(), null, null);

    expect($this->fermento->fresh()->custo_unitario_atual)->toBeNull()
        ->and($this->pao->fresh()->custo_incompleto)->toBeTrue();
});

it('a ficha avisa o custo projetado', function () {
    app(CustoInsumoService::class)->definirCustoProjetado($this->fermento, $this->pacoteFermento, '21.43');

    Livewire::test(EditProduto::class, ['record' => $this->pao->id])
        ->assertSee('Custo projetado: Fermento seco ainda sem compra');
});

it('registra as linhas preenchidas como uma compra só (caso 22.2)', function () {
    $compras = Compra::count();
    $pacoteCafe = $this->cafe->embalagens()->firstWhere('padrao_compra', true);

    Livewire::test(AtualizarPrecos::class)
        ->assertSee('Café Estrada Real')
        ->assertSet("linhas.{$this->cafe->id}.embalagem_id", (string) $pacoteCafe->id)
        ->set("linhas.{$this->cafe->id}.preco", '30,00')
        ->set("linhas.{$this->cafe->id}.qtd", '2')
        ->set("linhas.{$this->copo->id}.preco", '300')
        ->call('registrar')
        ->assertHasNoErrors()
        ->assertNotified('Preços atualizados')
        ->assertSet("linhas.{$this->cafe->id}.preco", null);

    expect(Compra::count())->toBe($compras + 1);
    $compra = Compra::query()->latest('id')->first();
    expect($compra->itens)->toHaveCount(2)
        ->and((string) $compra->itens->firstWhere('insumo_id', $this->cafe->id)->preco_total)->toBe('60.00')
        ->and((string) $this->cafe->fresh()->custo_unitario_atual)->toBe('0.060000')
        ->and((string) $this->copo->fresh()->custo_unitario_atual)->toBe('0.300000');
});

it('não grava nada com linha inválida (caso 22.2)', function () {
    $compras = Compra::count();

    Livewire::test(AtualizarPrecos::class)
        ->set("linhas.{$this->cafe->id}.preco", '-5')
        ->set("linhas.{$this->copo->id}.preco", '300')
        ->set("linhas.{$this->copo->id}.qtd", '0')
        ->call('registrar')
        ->assertHasErrors(["linhas.{$this->cafe->id}.preco", "linhas.{$this->copo->id}.preco"]);

    Livewire::test(AtualizarPrecos::class)
        ->call('registrar')
        ->assertNotified('Nada para registrar: preencha o preço de algum insumo.');

    expect(Compra::count())->toBe($compras);
});

it('insumo sem compra: preço vira projeção; com "Comprei", vira compra (caso 22.2)', function () {
    $compras = Compra::count();

    Livewire::test(AtualizarPrecos::class)
        ->set('soSemCompra', true)
        ->assertSee('Fermento seco')
        ->assertDontSee('Café Estrada Real')
        ->set("linhas.{$this->fermento->id}.preco", '21,43')
        ->call('registrar')
        ->assertHasNoErrors()
        // a tela volta com a projeção preenchida
        ->assertSet("linhas.{$this->fermento->id}.preco", '21.43')
        ->assertSee('projetado: R$ 21,43');

    expect(Compra::count())->toBe($compras)
        ->and((string) $this->fermento->fresh()->custo_projetado)->toBe('0.042860');

    Livewire::test(AtualizarPrecos::class)
        ->set("linhas.{$this->fermento->id}.comprei", true)
        ->assertSet("linhas.{$this->fermento->id}.preco", null)
        ->set("linhas.{$this->fermento->id}.preco", '25')
        ->call('registrar');

    expect(Compra::count())->toBe($compras + 1)
        ->and((string) $this->fermento->fresh()->custo_unitario_atual)->toBe('0.050000');
});

it('o colaborador não acessa', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    $this->get(AtualizarPrecos::getUrl())->assertForbidden();
});
