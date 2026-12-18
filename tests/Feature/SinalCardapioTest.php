<?php

use App\Domain\Vendas\SetorPreparo;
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

it('o cardápio da loja em A5 tem uma folha por categoria, com as abas de todas e a da folha destacada', function () {
    $novo = fn (string $nome, string $categoria) => Produto::create(['nome' => $nome, 'categoria' => $categoria, 'preco_venda' => '5.00', 'cmv_alvo' => '0.30', 'no_cardapio' => true]);
    $novo('Brigadeiro', 'Doces');
    $novo('Coxinha', 'Salgados');
    foreach (range(1, CardapioLoja::LINHAS_A5 + 2) as $i) {
        $novo(sprintf('Café %02d', $i), 'Cafés');
    }

    $tela = Livewire::test(CardapioLoja::class, ['formato' => 'a5'])
        ->assertOk()
        ->assertSee('Uma folha A5 por categoria')
        ->assertSeeInOrder(['Cafés', 'Café 01', 'Café 18', 'Cafés', '(continuação)', 'Café 19', 'Doces', 'Brigadeiro', 'Salgados', 'Coxinha']);

    $html = $tela->html();
    expect(substr_count($html, 'class="pagina"'))->toBe(4)
        // 3 abas em cada uma das 4 folhas: 2 normais e a da folha, ativa
        ->and(substr_count($html, 'class="aba"'))->toBe(8)
        ->and(substr_count($html, 'class="aba ativa"'))->toBe(4)
        ->and($html)->toContain('size: A5');

    Livewire::test(CardapioLoja::class)->assertDontSee('size: A5')->callAction('formato')->assertSet('formato', 'a5');
});

it('no cardápio da loja a categoria com subcategorias ganha um subtítulo por subcategoria', function () {
    $novo = fn (string $nome, ?string $sub, bool $porcao = false) => Produto::create(['nome' => $nome, 'categoria' => 'Pães', 'subcategoria' => $sub, 'preco_venda' => '5.00', 'cmv_alvo' => '0.30', 'no_cardapio' => true, 'eh_porcao' => $porcao]);
    $novo('Rosca de canela', 'Roscas');
    $novo('Pão de queijo (porção 10)', 'Pães de queijo', true);
    $novo('Pão de queijo', 'Pães de queijo');
    $novo('Pão na chapa', null);

    Livewire::test(CardapioLoja::class)
        ->assertSeeInOrder(['Pães', 'Pão na chapa', 'Pães de queijo', 'Pão de queijo', 'Pão de queijo (porção 10)', 'Roscas', 'Rosca de canela'])
        ->assertDontSee('Unidades');

    expect(substr_count(Livewire::test(CardapioLoja::class)->html(), 'class="tipo"'))->toBe(2);

    Livewire::test(CardapioLoja::class, ['formato' => 'a5'])
        ->assertSeeInOrder(['Pão na chapa', 'Pães de queijo', 'Pão de queijo', 'Roscas', 'Rosca de canela']);
});

it('no A5 a folha que continua um grupo repete o subtítulo dele', function () {
    $novo = fn (string $nome, string $sub) => Produto::create(['nome' => $nome, 'categoria' => 'Cafés', 'subcategoria' => $sub, 'preco_venda' => '5.00', 'cmv_alvo' => '0.30', 'no_cardapio' => true]);
    foreach (range(1, 6) as $i) {
        $novo("Clássico {$i}", 'Clássicos');
    }
    foreach (range(1, 12) as $i) {
        $novo(sprintf('Método %02d', $i), 'Métodos');
    }

    // 1 + 6 + 1 + 10 = 18 na primeira folha; a segunda repete "Métodos" e traz os 2 que faltam
    $paginas = CardapioLoja::paginasA5(collect(['Cafés' => Produto::query()->where('categoria', 'Cafés')->orderBy('nome')->get()->groupBy('subcategoria')]));

    expect($paginas)->toHaveCount(2)
        ->and($paginas[0]['linhas'])->toHaveCount(18)
        ->and($paginas[1]['linhas'][0]['tipo'])->toBe('Métodos')
        ->and($paginas[1]['linhas'][1]['produto']->nome)->toBe('Método 11')
        ->and($paginas[1]['continua'])->toBeTrue();
});

it('o setor de preparo nasce cozinha e é salvo pela ficha', function () {
    expect($this->cafe->refresh()->setor_preparo)->toBe(SetorPreparo::Cozinha);

    Livewire::test(EditProduto::class, ['record' => $this->cafe->getRouteKey()])
        ->fillForm(['setor_preparo' => 'barista'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->cafe->refresh()->setor_preparo)->toBe(SetorPreparo::Barista)
        ->and($this->cafe->duplicar('Café coado 200 ml', false)->setor_preparo)->toBe(SetorPreparo::Barista);
});
