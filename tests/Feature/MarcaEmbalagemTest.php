<?php

use App\Filament\Pages\ListaIngredientes;
use App\Filament\Resources\Insumos\Pages\EditInsumo;
use App\Filament\Resources\Insumos\Pages\ListInsumos;
use App\Filament\Resources\Insumos\RelationManagers\EmbalagensRelationManager;
use App\Models\Compra;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Models\User;
use App\Services\CustoInsumoService;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\CreateAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-11-20 10:00');
    $this->actingAs(User::factory()->create());
    $this->seed(InsumosSeeder::class);
    $this->cafe = Insumo::firstWhere('nome', 'Café Estrada Real');
});

function comprarCafe(Embalagem $embalagem, string $data, string $preco = '30.00'): Compra
{
    $compra = Compra::create(['data' => $data]);
    $compra->itens()->create(['insumo_id' => $embalagem->insumo_id, 'embalagem_id' => $embalagem->id, 'qtd_embalagens' => '1', 'preco_total' => $preco]);

    return $compra;
}

it('a marca da planilha fica nas embalagens do insumo', function () {
    expect($this->cafe->embalagens()->sole()->marca)->toBe('3 Corações');
});

it('aceita a mesma embalagem em outra marca, mas não repetida na mesma marca', function () {
    $tela = fn () => Livewire::test(EmbalagensRelationManager::class, ['ownerRecord' => $this->cafe, 'pageClass' => EditInsumo::class]);

    $tela()->mountTableAction(CreateAction::class)
        ->fillForm(['nome' => 'Pacote', 'marca' => 'Pilão', 'tipo_conteudo' => 'unidade', 'quantidade_contida' => '500', 'unidade_contida' => 'g'])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    $tela()->mountTableAction(CreateAction::class)
        ->fillForm(['nome' => 'Pacote', 'marca' => '3 Corações', 'tipo_conteudo' => 'unidade', 'quantidade_contida' => '250', 'unidade_contida' => 'g'])
        ->callMountedTableAction()
        ->assertHasTableActionErrors(['nome' => 'unique']);

    expect($this->cafe->embalagens()->where('nome', 'Pacote')->pluck('marca')->sort()->values()->all())->toBe(['3 Corações', 'Pilão']);
});

it('a marca em uso é a da última compra; sem compra, a da embalagem padrão', function () {
    $pilao = $this->cafe->embalagens()->create(['nome' => 'Pacote', 'marca' => 'Pilão', 'quantidade_contida' => '500', 'unidade_contida' => 'g']);
    $servico = app(CustoInsumoService::class);

    // Compra da planilha (hoje, 3 Corações)
    expect($servico->marcasEmUso([$this->cafe->id]))->toBe([$this->cafe->id => '3 Corações']);

    comprarCafe($pilao, '2026-11-21');
    expect($servico->marcasEmUso([$this->cafe->id])[$this->cafe->id])->toBe('Pilão');

    // Mesma data: vale a compra lançada por último
    comprarCafe($this->cafe->embalagens()->firstWhere('marca', '3 Corações'), '2026-11-21');
    expect($servico->marcasEmUso([$this->cafe->id])[$this->cafe->id])->toBe('3 Corações');

    // Sem compra: a da embalagem padrão
    $manteiga = Insumo::create(['nome' => 'Manteiga', 'categoria_insumo_id' => $this->cafe->categoria_insumo_id, 'unidade_base' => 'g']);
    $manteiga->embalagens()->create(['nome' => 'Tablete', 'marca' => 'Aviação', 'quantidade_contida' => '200', 'unidade_contida' => 'g', 'padrao_compra' => true]);
    expect($servico->marcasEmUso([$manteiga->id]))->toBe([$manteiga->id => 'Aviação']);
});

it('mostra a marca em uso na lista de insumos e na lista de ingredientes', function () {
    $this->seed(FichasSeeder::class);
    comprarCafe($this->cafe->embalagens()->create(['nome' => 'Pacote', 'marca' => 'Pilão', 'quantidade_contida' => '500', 'unidade_contida' => 'g']), '2026-11-21');

    Livewire::test(ListInsumos::class)->assertSeeHtmlInOrder(['Café Estrada Real', 'Pilão']);
    Livewire::test(ListaIngredientes::class)->assertSeeHtmlInOrder(['Café Estrada Real', 'Pilão']);
});
