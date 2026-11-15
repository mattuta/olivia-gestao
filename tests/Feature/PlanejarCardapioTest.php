<?php

use App\Filament\Pages\ImprimirCardapio;
use App\Filament\Pages\PlanejarCardapio;
use App\Models\CardapioItem;
use App\Models\Produto;
use App\Models\User;
use App\Services\PlanejamentoCardapioService;
use Database\Seeders\CenarioExemploSeeder;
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

function itemDoEstado(Produto $produto): array
{
    return ['tipo' => 'produto', 'produto_id' => (string) $produto->id, 'nome_ideia' => null, 'custo_estimado' => null, 'preco_planejado' => null, 'quantidade_dia' => null];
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
        ['nome' => 'Bebidas quentes', 'itens' => [itemDoEstado(cafeDoRascunho())]],
        ['nome' => 'Doces', 'itens' => [itemDoEstado(Produto::firstWhere('nome', 'Brigadeiro'))]],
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
        ->assertNotified('O rascunho não tem nenhum produto com ficha: aplicar desativaria todos os produtos.');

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

it('planeja ideias sem ficha: CMV pelo custo estimado, fora do aplicar (caso 14.1)', function () {
    Livewire::test(PlanejarCardapio::class)
        ->set('data.secoes', [['nome' => 'Doces', 'itens' => [
            ['tipo' => 'produto', 'produto_id' => (string) cafeDoRascunho()->id, 'preco_planejado' => '3.50'],
            ['tipo' => 'ideia', 'nome_ideia' => 'Torta de limão', 'custo_estimado' => '2.4', 'preco_planejado' => '9'],
            ['tipo' => 'ideia', 'nome_ideia' => 'Chá gelado', 'custo_estimado' => null, 'preco_planejado' => '7'],
        ]]])
        ->assertSee('26,7%')
        ->assertSee('custo a definir')
        ->assertSee('24,4%')
        ->call('salvar')
        ->assertNotified('Rascunho salvo')
        ->callAction('aplicar')
        ->assertNotified('Cardápio aplicado');

    expect(CardapioItem::query()->whereNull('produto_id')->pluck('nome_ideia')->all())->toBe(['Torta de limão', 'Chá gelado'])
        ->and(CardapioItem::firstWhere('nome_ideia', 'Torta de limão')->custo_estimado)->toBe('2.400000')
        ->and(CardapioItem::firstWhere('nome_ideia', 'Torta de limão')->preco_planejado)->toBe('9.00')
        ->and(Produto::where('nome', 'Torta de limão')->exists())->toBeFalse()
        ->and(cafeDoRascunho()->preco_venda)->toBe('3.50');
});

it('não aplica um rascunho só com ideias', function () {
    app(PlanejamentoCardapioService::class)->salvar([['nome' => 'Doces', 'itens' => [['tipo' => 'ideia', 'nome_ideia' => 'Torta', 'preco_planejado' => '9']]]]);

    expect(fn () => app(PlanejamentoCardapioService::class)->aplicar())->toThrow(LogicException::class, 'nenhum produto com ficha')
        ->and(cafeDoRascunho()->ativo)->toBeTrue();
});

it('cria a ficha de uma ideia e coloca o produto no rascunho', function () {
    app(PlanejamentoCardapioService::class)->salvar([['nome' => 'Doces', 'itens' => [
        ['tipo' => 'ideia', 'nome_ideia' => 'Torta de limão', 'custo_estimado' => '2.40', 'preco_planejado' => '9.00', 'quantidade_dia' => '5'],
    ]]]);

    $pagina = Livewire::test(PlanejarCardapio::class);
    $chave = array_key_first($pagina->get('data.secoes'));
    $item = array_key_first($pagina->get("data.secoes.{$chave}.itens"));

    $pagina->callAction([
        ['name' => 'criarFicha', 'arguments' => ['item' => $item], 'context' => ['schemaComponent' => "form.secoes.{$chave}.itens"]],
    ])->assertNotified('Ficha "Torta de limão" criada');

    $torta = Produto::firstWhere('nome', 'Torta de limão');

    expect($torta->ativo)->toBeFalse()
        ->and($torta->preco_venda)->toBe('9.00')
        ->and($torta->categoria)->toBe('Doces')
        ->and($torta->cmv_alvo)->toBe('0.3000')
        ->and(CardapioItem::sole()->produto_id)->toBe($torta->id)
        ->and(CardapioItem::sole()->nome_ideia)->toBeNull()
        ->and(CardapioItem::sole()->quantidade_dia)->toBe('5.000');

    expect(fn () => app(PlanejamentoCardapioService::class)->criarFicha(['nome_ideia' => 'Torta de limão'], 'Doces'))
        ->toThrow(LogicException::class, 'Já existe um produto');
});

it('mostra o mix estimado e quanto da meta ele cobre', function () {
    $this->seed(CenarioExemploSeeder::class);

    Livewire::test(PlanejarCardapio::class)
        ->assertSee('Preencha')
        ->set('data.secoes', [['nome' => 'Cafés', 'itens' => [
            ['tipo' => 'produto', 'produto_id' => (string) cafeDoRascunho()->id, 'preco_planejado' => '3.50', 'quantidade_dia' => '40'],
            ['tipo' => 'ideia', 'nome_ideia' => 'Torta de limão', 'custo_estimado' => '2.40', 'preco_planejado' => '9.00', 'quantidade_dia' => '5'],
            ['tipo' => 'ideia', 'nome_ideia' => 'Chá gelado', 'preco_planejado' => '7.00', 'quantidade_dia' => '10'],
        ]]])
        ->assertSee('R$ 185,00')
        ->assertSee('Cobre da meta do dia')
        ->assertSee('1 item(ns) com vendas por dia ficaram fora do mix');

    $servico = app(PlanejamentoCardapioService::class);
    $resultado = $servico->calcular([['nome' => 'Cafés', 'itens' => [
        ['tipo' => 'produto', 'produto_id' => (string) cafeDoRascunho()->id, 'preco_planejado' => '3.50', 'quantidade_dia' => '40'],
    ]]]);
    $mes = $servico->mesDeReferencia();
    $projecao = $servico->projecao($resultado);

    expect((string) $resultado->mix->faturamento)->toBe('140.000000')
        ->and($projecao->diasAbertos)->toBe($mes->parametros->diasAbertos)
        ->and((string) $projecao->custosFixos)->toBe((string) $mes->resultado->custosFixos);
});
