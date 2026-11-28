<?php

use App\Filament\Pages\ListaIngredientes;
use App\Models\Insumo;
use App\Models\Produto;
use App\Models\User;
use App\Support\Perfil;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    Produto::query()->where('nome', '!=', 'Café coado 100 ml')->update(['ativo' => false]);
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));
});

it('lista os insumos das fichas ativas, inclusive os de dentro das preparações, com a embalagem de compra', function () {
    // Café coado 100 ml: lote de café coado (Café Estrada Real) + sachê, copo, palito e guardanapo
    Livewire::test(ListaIngredientes::class)
        ->assertOk()
        ->assertSee('5 insumos usados pela ficha ativa')
        ->assertSeeHtmlInOrder(['Café Estrada Real', '1 Pacote = 500 g', 'Café coado 100 ml'])
        ->assertSee('Copo de papel')
        ->assertSee('1 Pacote = ? (conteúdo pendente)')
        ->assertDontSee('Polvilho doce');
});

it('ordena os insumos sem ligar para acento e maiúscula', function () {
    Insumo::query()->where('nome', 'Copo de papel')->update(['nome' => 'Óleo (teste)']);
    Insumo::query()->where('nome', 'Palito para café')->update(['nome' => 'açúcar (teste)']);
    Insumo::query()->where('nome', 'Guardanapo papel 24x22 folha simples')->update(['nome' => 'Bandeja (teste)']);
    Insumo::query()->where('nome', 'Açúcar cristal branco sachê 5g')->update(['nome' => 'Zimbro (teste)']);
    Insumo::query()->whereIn('nome', ['Óleo (teste)', 'açúcar (teste)', 'Bandeja (teste)', 'Zimbro (teste)'])
        ->update(['categoria_insumo_id' => Insumo::query()->firstWhere('nome', 'Café Estrada Real')->categoria_insumo_id]);

    Livewire::test(ListaIngredientes::class)
        ->assertSeeInOrder(['açúcar (teste)', 'Bandeja (teste)', 'Café Estrada Real', 'Óleo (teste)', 'Zimbro (teste)']);
});

it('marca o insumo inativo usado numa ficha ativa', function () {
    Insumo::query()->where('nome', 'Copo de papel')->update(['ativo' => false]);

    Livewire::test(ListaIngredientes::class)->assertSeeHtmlInOrder(['Copo de papel', 'inativo']);
});

it('sem ficha ativa, mostra a lista vazia', function () {
    Produto::query()->update(['ativo' => false]);

    Livewire::test(ListaIngredientes::class)->assertSee('Nenhuma ficha ativa usa insumos ainda.');
});

it('o colaborador também abre a lista', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]))
        ->get(ListaIngredientes::getUrl())
        ->assertOk();
});
