<?php

use App\Filament\Resources\Produtos\Pages\CreateProduto;
use App\Filament\Resources\Produtos\Pages\EditProduto;
use App\Filament\Resources\Produtos\Pages\ImprimirProduto;
use App\Filament\Resources\Produtos\Pages\ListProdutos;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Models\User;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

function produtoCafe(): Produto
{
    return Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
}

it('lista produtos com CMV, alvo e preço sugerido', function () {
    Livewire::test(ListProdutos::class)
        ->assertOk()
        ->assertSee('Café coado 100 ml')
        ->assertSee('R$ 3,25')
        ->assertSee('R$ 0,78')
        ->assertSee('23,9%')
        ->assertSee('25,0%')
        ->assertSee('R$ 3,10');
});

it('mostra o quadro de resultado do café coado (caso 3.1)', function () {
    Livewire::test(EditProduto::class, ['record' => produtoCafe()->getRouteKey()])
        ->assertOk()
        ->assertFormSet(['cmv_alvo' => '25'])
        ->assertSeeHtmlInOrder(['Custo unitário', 'R$ 0,7759', 'CMV', '23,9%', 'alvo 25,0%', 'Status', 'ok', 'Preço sugerido', 'R$ 3,10', 'Margem de contribuição', 'R$ 2,47', 'Markup', '4,19×'])
        ->assertSee('Custo incompleto: Palito para café');
});

it('cria produto com componentes e custo adicional, gravando CMV alvo como fração', function () {
    $lote = Preparacao::query()->firstWhere('nome', 'Café coado (lote)');
    $copo = Insumo::query()->firstWhere('nome', 'Copo de papel');
    $undo = Repeater::fake();

    Livewire::test(CreateProduto::class)
        ->fillForm([
            'nome' => 'Café coado 200 ml',
            'categoria' => 'Bebidas quentes',
            'porcao_descricao' => '200 ml',
            'preco_venda' => '5.00',
            'cmv_alvo' => '20',
            'rendimento' => '1',
            'componentes' => [
                ['item' => "preparacao:{$lote->id}", 'quantidade' => '200', 'unidade' => 'ml', 'fator_correcao' => '1'],
                ['item' => "insumo:{$copo->id}", 'quantidade' => '1', 'unidade' => 'un', 'fator_correcao' => '1'],
            ],
            'custosAdicionais' => [
                ['descricao' => 'Água + energia', 'valor' => '0.10', 'entra_no_cmv' => true],
            ],
        ])
        // 0,6597 + 0,2945 + 0,10 = 1,0542 → 21,1% > 20%
        ->assertSeeHtmlInOrder(['Custo unitário', 'R$ 1,0542', 'Status', 'acima do alvo'])
        ->call('create')
        ->assertHasNoFormErrors();

    $undo();

    $produto = Produto::query()->firstWhere('nome', 'Café coado 200 ml');

    expect($produto->cmv_alvo)->toBe('0.2000')
        ->and($produto->custo_unitario)->toBe('1.054200')
        ->and($produto->cmv_percentual)->toBe('0.2108')
        ->and($produto->status_cmv->value)->toBe('acima_do_alvo')
        ->and($produto->componentes()->count())->toBe(2)
        ->and($produto->custosAdicionais()->count())->toBe(1);
});

it('valida o CMV alvo entre 5% e 95%', function () {
    Livewire::test(CreateProduto::class)
        ->fillForm(['nome' => 'X', 'preco_venda' => '5', 'cmv_alvo' => '99', 'rendimento' => '1'])
        ->call('create')
        ->assertHasFormErrors(['cmv_alvo']);
});

it('abre a ficha para impressão', function () {
    Livewire::test(ImprimirProduto::class, ['record' => produtoCafe()->getRouteKey()])
        ->assertOk()
        ->assertSee('Café coado (lote)')
        ->assertSee('R$ 0,3299')
        ->assertSee('Água + energia')
        ->assertSee('R$ 0,78')
        ->assertSee('23,9%')
        ->assertSee('Palito para café');
});

it('mostra a composição do custo no resumo da ficha', function () {
    // 0,32985 ÷ 0,77585 = 42,5% do custo é o café
    Livewire::test(EditProduto::class, ['record' => produtoCafe()->getRouteKey()])
        ->assertSee('Composição do custo')
        ->assertSeeHtmlInOrder(['Café coado (lote)', 'R$ 0,3299', '42,5%'])
        ->assertSee('Palito para café')
        ->assertDontSee('Composição em');
});

it('avisa no resumo que o rendimento divide o custo dos componentes', function () {
    // componentes 0,72585 ÷ 4 = 0,181463 + 0,05 de água e energia = 0,231463
    Livewire::test(EditProduto::class, ['record' => produtoCafe()->getRouteKey()])
        ->assertDontSee('são divididos por')
        ->fillForm(['rendimento' => '4'])
        ->assertSee('Rendimento 4: os componentes (R$ 0,7259 nas linhas) são divididos por 4 — cada venda custa R$ 0,2315.');
});
