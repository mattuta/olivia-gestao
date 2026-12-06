<?php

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

it('duplica a ficha com componentes, custos adicionais e o mesmo custo (caso 3.1)', function () {
    $copia = $this->cafe->duplicar('Café coado 100 ml canela', false);

    expect($copia->id)->not->toBe($this->cafe->id)
        ->and($copia->ativo)->toBeFalse()
        ->and($copia->categoria)->toBe($this->cafe->categoria)
        ->and($copia->preco_venda)->toBe('3.25')
        ->and($copia->cmv_alvo)->toBe($this->cafe->cmv_alvo)
        ->and($copia->custo_unitario)->toBe($this->cafe->custo_unitario)
        ->and($copia->custo_incompleto)->toBeTrue()
        ->and($copia->componentes)->toHaveCount($this->cafe->componentes()->count())
        ->and($copia->custosAdicionais)->toHaveCount($this->cafe->custosAdicionais()->count())
        ->and($copia->componentes->pluck('item_id', 'ordem')->all())->toBe($this->cafe->componentes->pluck('item_id', 'ordem')->all());

    // a original não muda
    expect($this->cafe->componentes()->count())->toBe($copia->componentes->count());
});

it('mudar a cópia não mexe na original', function () {
    $custoOriginal = $this->cafe->custo_unitario;
    $copia = $this->cafe->duplicar('Café coado 100 ml canela', true);

    $copia->componentes()->first()->update(['quantidade' => '200']);

    expect($this->cafe->refresh()->custo_unitario)->toBe($custoOriginal)
        ->and($copia->refresh()->custo_unitario)->not->toBe($custoOriginal);
});

it('o botão Duplicar pede o nome, cria a cópia desativada e abre a edição', function () {
    Livewire::test(ListProdutos::class)
        ->mountTableAction('duplicar', $this->cafe)
        ->assertTableActionDataSet(['nome' => 'Café coado 100 ml (cópia)', 'ativo' => false])
        ->setTableActionData(['nome' => 'Café coado 100 ml baunilha'])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors()
        ->assertNotified('Ficha duplicada: Café coado 100 ml baunilha')
        ->assertRedirect(EditProduto::getUrl(['record' => Produto::query()->firstWhere('nome', 'Café coado 100 ml baunilha')]));

    expect(Produto::query()->firstWhere('nome', 'Café coado 100 ml baunilha')->ativo)->toBeFalse();
});

it('não duplica com nome já usado', function () {
    Livewire::test(ListProdutos::class)
        ->callTableAction('duplicar', $this->cafe, data: ['nome' => 'Café coado 100 ml'])
        ->assertHasTableActionErrors(['nome' => 'unique']);

    expect(Produto::query()->where('nome', 'Café coado 100 ml')->count())->toBe(1);
});
