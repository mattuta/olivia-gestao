<?php

use App\Filament\Pages\CardapioLoja;
use App\Filament\Resources\Produtos\Pages\EditProduto;
use App\Filament\Resources\Produtos\Pages\ListProdutos;
use App\Models\Produto;
use App\Models\User;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
});

it('produto nasce fora do cardápio', function () {
    expect($this->cafe->refresh()->no_cardapio)->toBeFalse();
});

it('o sinal Cardápio é salvo pela ficha sem mudar o custo', function () {
    $custo = $this->cafe->custo_unitario;

    Livewire::test(EditProduto::class, ['record' => $this->cafe->getRouteKey()])
        ->assertSchemaStateSet(['no_cardapio' => false])
        ->fillForm(['no_cardapio' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->cafe->refresh()->no_cardapio)->toBeTrue()
        ->and($this->cafe->custo_unitario)->toBe($custo);
});

it('a lista filtra pelo sinal Cardápio', function () {
    $this->cafe->update(['no_cardapio' => true]);
    $fora = Produto::query()->whereKeyNot($this->cafe->id)->get();

    Livewire::test(ListProdutos::class)
        ->filterTable('no_cardapio', true)
        ->assertCanSeeTableRecords([$this->cafe])
        ->assertCanNotSeeTableRecords($fora);
});

it('a cópia de Duplicar nasce fora do cardápio', function () {
    $this->cafe->update(['no_cardapio' => true]);

    expect($this->cafe->duplicar('Café coado 100 ml canela', true)->no_cardapio)->toBeFalse();
});

it('o cardápio da loja mostra só os produtos com o sinal, por categoria, sem custo', function () {
    $this->cafe->update(['no_cardapio' => true, 'categoria' => 'Bebidas quentes']);
    Produto::create(['nome' => 'Cookie da casa', 'preco_venda' => '7.50', 'cmv_alvo' => '0.30', 'no_cardapio' => true]);
    Produto::create(['nome' => 'Bolo de teste', 'categoria' => 'Doces', 'preco_venda' => '9.00', 'cmv_alvo' => '0.30']);

    Livewire::test(CardapioLoja::class)
        ->assertOk()
        ->assertSeeInOrder(['Bebidas quentes', 'Café coado 100 ml', '100 ml', 'R$ 3,25', 'Outros', 'Cookie da casa', 'R$ 7,50'])
        ->assertDontSee('Bolo de teste')
        ->assertDontSee('CMV')
        ->assertSee('images/marca/logo.svg')
        ->assertSee('images/marca/rodape.jpg');
});

it('o cardápio da loja avisa quando nenhum produto tem o sinal', function () {
    Livewire::test(CardapioLoja::class)
        ->assertOk()
        ->assertSee('Nenhum produto marcado como');
});

it('o colaborador não abre o cardápio da loja', function () {
    $this->actingAs(User::factory()->create(['perfil' => 'colaborador']));

    $this->get(CardapioLoja::getUrl())->assertForbidden();
});

it('no cardápio da loja as unidades vêm antes das porções, com subtítulo só quando há os dois', function () {
    $novo = fn (string $nome, string $categoria, bool $porcao) => Produto::create(['nome' => $nome, 'categoria' => $categoria, 'preco_venda' => '5.00', 'cmv_alvo' => '0.30', 'no_cardapio' => true, 'eh_porcao' => $porcao]);
    $novo('Pão de queijo (porção 10)', 'Salgados', true);
    $novo('Pão de queijo', 'Salgados', false);
    $novo('Coxinha', 'Salgados', false);
    $novo('Brigadeiro', 'Doces', false);

    Livewire::test(CardapioLoja::class)
        ->assertSeeInOrder(['Doces', 'Brigadeiro', 'Salgados', 'Unidades', 'Coxinha', 'Pão de queijo', 'Porções', 'Pão de queijo (porção 10)'])
        ->assertDontSeeHtml('<tr class="tipo"><td colspan="3">Unidades</td></tr>'."\n".'                                                <tr>'."\n".'                                                    <td>Brigadeiro</td>');

    expect(substr_count(Livewire::test(CardapioLoja::class)->html(), 'class="tipo"'))->toBe(2);
});

it('a cópia de Duplicar mantém o É porção', function () {
    $this->cafe->update(['eh_porcao' => true]);

    expect($this->cafe->duplicar('Café coado 200 ml', false)->eh_porcao)->toBeTrue();
});
