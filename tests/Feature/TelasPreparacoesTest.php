<?php

use App\Filament\Resources\Preparacoes\Pages\CreatePreparacao;
use App\Filament\Resources\Preparacoes\Pages\EditPreparacao;
use App\Filament\Resources\Preparacoes\Pages\ListPreparacoes;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\User;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

function idInsumo(string $nome): int
{
    return Insumo::query()->where('nome', $nome)->value('id');
}

it('lista preparações com custo do lote e por unidade', function () {
    Livewire::test(ListPreparacoes::class)
        ->assertOk()
        ->assertSee('Café coado (lote)')
        ->assertSee('R$ 6,60')
        ->assertSee('R$ 0,003299 / ml');
});

it('cria preparação com sub-receita e mostra o custo ao vivo', function () {
    $lote = Preparacao::query()->firstWhere('nome', 'Café coado (lote)');
    $undo = Repeater::fake();

    Livewire::test(CreatePreparacao::class)
        ->fillForm([
            'nome' => 'Garrafa térmica de café',
            'rendimento_qtd' => '10',
            'rendimento_unidade' => 'un',
            'componentes' => [
                ['item' => "preparacao:{$lote->id}", 'quantidade' => '1', 'unidade' => 'l', 'fator_correcao' => '1'],
                ['item' => 'insumo:'.idInsumo('Palito para café'), 'quantidade' => '10', 'unidade' => 'un', 'fator_correcao' => '1'],
            ],
        ])
        ->assertSeeHtmlInOrder(['Custo do lote', 'R$ 3,30'])
        ->assertSee('Custo incompleto: Palito para café')
        ->call('create')
        ->assertHasNoFormErrors();

    $undo();

    $garrafa = Preparacao::query()->firstWhere('nome', 'Garrafa térmica de café');

    expect($garrafa->componentes()->count())->toBe(2)
        ->and($garrafa->componentes()->first()->item_type)->toBe('preparacao')
        ->and($garrafa->custo_lote)->toBe('3.298500')
        ->and($garrafa->custo_incompleto)->toBeTrue();
});

it('bloqueia unidade incompatível no formulário (caso 2.4)', function () {
    $undo = Repeater::fake();

    Livewire::test(CreatePreparacao::class)
        ->fillForm([
            'nome' => 'Errada',
            'rendimento_qtd' => '1',
            'rendimento_unidade' => 'l',
            'componentes' => [
                ['item' => 'insumo:'.idInsumo('Café Estrada Real'), 'quantidade' => '100', 'unidade' => 'ml', 'fator_correcao' => '1'],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['componentes']);

    $undo();

    expect(Preparacao::query()->where('nome', 'Errada')->exists())->toBeFalse();
});

it('bloqueia ciclo de sub-receitas no formulário (caso 2.2)', function () {
    $lote = Preparacao::query()->firstWhere('nome', 'Café coado (lote)');
    $outra = Preparacao::query()->create(['nome' => 'Outra', 'rendimento_qtd' => '1', 'rendimento_unidade' => 'l']);
    $outra->componentes()->create(['item_type' => 'preparacao', 'item_id' => $lote->id, 'quantidade' => '1', 'unidade' => 'l']);

    $undo = Repeater::fake();

    Livewire::test(EditPreparacao::class, ['record' => $lote->getRouteKey()])
        ->fillForm([
            'componentes' => [
                ['item' => "preparacao:{$outra->id}", 'quantidade' => '1', 'unidade' => 'l', 'fator_correcao' => '1'],
            ],
        ])
        ->call('save')
        ->assertHasFormErrors(['componentes']);

    $undo();

    expect($lote->fresh()->componentes()->first()->item_type)->toBe('insumo');
});

it('abre a edição com os componentes carregados', function () {
    $lote = Preparacao::query()->firstWhere('nome', 'Café coado (lote)');

    Livewire::test(EditPreparacao::class, ['record' => $lote->getRouteKey()])
        ->assertOk()
        ->assertSeeHtmlInOrder(['Custo do lote', 'R$ 6,60', 'Custo por ml', 'R$ 0,003299']);
});

it('mostra a composição em gramas da preparação', function () {
    $lote = Preparacao::query()->firstWhere('nome', 'Café coado (lote)');

    Livewire::test(EditPreparacao::class, ['record' => $lote->getRouteKey()])
        ->assertSee('Composição em g')
        ->assertSeeHtmlInOrder(['Composição em g', '150 g', '100,0%']);
});
