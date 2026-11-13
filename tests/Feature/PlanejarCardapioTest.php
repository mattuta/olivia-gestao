<?php

use App\Filament\Pages\ImprimirCardapio;
use App\Filament\Pages\PlanejarCardapio;
use App\Models\CardapioItem;
use App\Models\Produto;
use App\Models\User;
use App\Services\PlanejamentoCardapioService;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

function produtoPlanejamento(string $nome, bool $ativo = true, string $preco = '6.00'): Produto
{
    return Produto::query()->create([
        'nome' => $nome, 'categoria' => 'Doces', 'rendimento' => '1', 'preco_venda' => $preco, 'cmv_alvo' => '0.30', 'ativo' => $ativo,
    ]);
}

function cafeDoRascunho(): Produto
{
    return Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
}

it('começa o rascunho pelo cardápio atual, agrupado pela categoria', function () {
    produtoPlanejamento('Brigadeiro');
    produtoPlanejamento('Bolo antigo', ativo: false);

    app(PlanejamentoCardapioService::class)->copiarAtual();

    expect(app(PlanejamentoCardapioService::class)->estado())->toBe([
        ['nome' => 'Bebidas quentes', 'itens' => [['produto_id' => (string) cafeDoRascunho()->id, 'preco_planejado' => null]]],
        ['nome' => 'Doces', 'itens' => [['produto_id' => (string) Produto::firstWhere('nome', 'Brigadeiro')->id, 'preco_planejado' => null]]],
    ]);

    Livewire::test(PlanejarCardapio::class)
        ->assertOk()
        ->assertSee('Bebidas quentes')
        ->assertSee('23,9%');
});

it('salva o rascunho com preço planejado e mostra o CMV novo (caso 10.1)', function () {
    Livewire::test(PlanejarCardapio::class)
        ->set('data.secoes', [['nome' => 'Bebidas quentes', 'itens' => [['produto_id' => (string) cafeDoRascunho()->id, 'preco_planejado' => '3.5']]]])
        ->assertSee('22,2%')
        ->assertSee('R$ 3,50')
        ->call('salvar')
        ->assertNotified('Rascunho salvo');

    expect(CardapioItem::sole()->preco_planejado)->toBe('3.50')
        ->and(cafeDoRascunho()->preco_venda)->toBe('3.25');
});

it('não salva produto repetido no rascunho', function () {
    $id = (string) cafeDoRascunho()->id;

    Livewire::test(PlanejarCardapio::class)
        ->set('data.secoes', [
            ['nome' => 'A', 'itens' => [['produto_id' => $id, 'preco_planejado' => null]]],
            ['nome' => 'B', 'itens' => [['produto_id' => $id, 'preco_planejado' => '4']]],
        ])
        ->assertSee('aparece mais de uma vez')
        ->call('salvar')
        ->assertNotified('"Café coado 100 ml" aparece mais de uma vez no cardápio.');

    expect(CardapioItem::count())->toBe(0);
});

it('aplica o rascunho: preço, entra e sai, sem mexer na categoria', function () {
    $novo = produtoPlanejamento('Cappuccino', ativo: false);
    $sai = produtoPlanejamento('Bolo de laranja');

    Livewire::test(PlanejarCardapio::class)
        ->set('data.secoes', [['nome' => 'Cafés', 'itens' => [
            ['produto_id' => (string) cafeDoRascunho()->id, 'preco_planejado' => '3.50'],
            ['produto_id' => (string) $novo->id, 'preco_planejado' => null],
        ]]])
        ->callAction('aplicar')
        ->assertNotified('Cardápio aplicado');

    expect(cafeDoRascunho()->preco_venda)->toBe('3.50')
        ->and(cafeDoRascunho()->categoria)->toBe('Bebidas quentes')
        ->and(cafeDoRascunho()->cmv_percentual)->toBe('0.2217')
        ->and($novo->fresh()->ativo)->toBeTrue()
        ->and($novo->fresh()->categoria)->toBe('Doces')
        ->and($sai->fresh()->ativo)->toBeFalse()
        ->and(CardapioItem::query()->whereNotNull('preco_planejado')->count())->toBe(0);
});

it('não aplica rascunho vazio', function () {
    expect(fn () => app(PlanejamentoCardapioService::class)->aplicar())->toThrow(LogicException::class);

    Livewire::test(PlanejarCardapio::class)
        ->callAction('aplicar')
        ->assertNotified('O rascunho está vazio: aplicar desativaria todos os produtos.');

    expect(cafeDoRascunho()->ativo)->toBeTrue();
});

it('imprime o rascunho e tira do rascunho o produto excluído', function () {
    $brigadeiro = produtoPlanejamento('Brigadeiro', preco: '4.00');
    app(PlanejamentoCardapioService::class)->salvar([['nome' => 'Doces', 'itens' => [
        ['produto_id' => $brigadeiro->id, 'preco_planejado' => '4.50'],
        ['produto_id' => cafeDoRascunho()->id, 'preco_planejado' => null],
    ]]]);

    Livewire::test(ImprimirCardapio::class)
        ->assertOk()
        ->assertSee('Brigadeiro')
        ->assertSee('R$ 4,50')
        ->assertSee('R$ 4,00');

    $brigadeiro->delete();

    expect(CardapioItem::count())->toBe(1);
});
