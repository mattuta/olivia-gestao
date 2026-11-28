<?php

use App\Filament\Resources\Compras\Pages\CreateCompra;
use App\Filament\Resources\Preparacoes\Pages\CreatePreparacao;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Insumo;
use App\Models\User;
use App\Services\CadastroInsumoService;
use App\Services\CustoInsumoService;
use App\Support\Perfil;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));
    $this->seed(InsumosSeeder::class);
    $this->cafe = Insumo::firstWhere('nome', 'Café Estrada Real');
    $this->undoRepeater = Repeater::fake();
});

afterEach(fn () => ($this->undoRepeater)());

function maisNaLinha(string $campo): TestAction
{
    return TestAction::make('createOption')->schemaComponent("itens.0.{$campo}", schema: 'form');
}

it('cria pela compra a embalagem de outra marca, já escolhida na linha', function () {
    $tela = Livewire::test(CreateCompra::class)
        ->fillForm(['data' => now()->toDateString(), 'itens' => [['insumo_id' => $this->cafe->id, 'qtd_embalagens' => '1', 'modo_preco' => 'total', 'preco_total' => '32.00']]])
        ->callAction(maisNaLinha('embalagem_id'), data: ['nome' => 'Pacote', 'marca' => 'Pilão', 'quantidade_contida' => '500', 'unidade_contida' => 'g'])
        ->assertHasNoActionErrors();

    $pilao = $this->cafe->embalagens()->firstWhere('marca', 'Pilão');

    expect($pilao->conteudo_base)->toBe('500.000')
        ->and($pilao->padrao_compra)->toBeFalse();

    $tela->assertSchemaStateSet(['itens.0.embalagem_id' => $pilao->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Compra::latest('id')->first()->itens()->sole()->embalagem_id)->toBe($pilao->id)
        ->and(app(CustoInsumoService::class)->marcasEmUso([$this->cafe->id])[$this->cafe->id])->toBe('Pilão');
});

it('não repete embalagem com o mesmo nome e marca', function () {
    Livewire::test(CreateCompra::class)
        ->fillForm(['itens' => [['insumo_id' => $this->cafe->id]]])
        ->callAction(maisNaLinha('embalagem_id'), data: ['nome' => 'Pacote', 'marca' => '3 Corações', 'quantidade_contida' => '250', 'unidade_contida' => 'g'])
        ->assertHasActionErrors(['nome']);

    expect($this->cafe->embalagens()->count())->toBe(1);
});

it('cria pela compra o insumo novo com a embalagem em que veio', function () {
    Livewire::test(CreateCompra::class)
        ->callAction(maisNaLinha('insumo_id'), data: [
            'nome' => 'Manteiga sem sal',
            'unidade_base' => 'g',
            'embalagem_nome' => 'Tablete',
            'embalagem_marca' => 'Aviação',
            'quantidade_contida' => '200',
            'unidade_contida' => 'g',
        ])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(fn () => [
            'itens.0.insumo_id' => Insumo::firstWhere('nome', 'Manteiga sem sal')->id,
            'itens.0.embalagem_id' => Insumo::firstWhere('nome', 'Manteiga sem sal')->embalagens()->sole()->id,
        ]);

    $manteiga = Insumo::firstWhere('nome', 'Manteiga sem sal');
    $tablete = $manteiga->embalagens()->sole();

    expect($manteiga->categoria->nome)->toBe('Ingrediente')
        ->and($tablete->marca)->toBe('Aviação')
        ->and($tablete->padrao_compra)->toBeTrue();
});

it('na compra, o insumo novo precisa da embalagem', function () {
    Livewire::test(CreateCompra::class)
        ->callAction(maisNaLinha('insumo_id'), data: ['nome' => 'Manteiga sem sal', 'unidade_base' => 'g'])
        ->assertHasActionErrors(['embalagem_nome', 'quantidade_contida', 'unidade_contida']);

    expect(Insumo::where('nome', 'Manteiga sem sal')->exists())->toBeFalse();
});

it('cria pela ficha técnica o insumo novo sem embalagem, já escolhido no componente', function () {
    Livewire::test(CreatePreparacao::class)
        ->fillForm(['componentes' => [['quantidade' => '230', 'fator_correcao' => '1']]])
        ->callAction(TestAction::make('createOption')->schemaComponent('componentes.0.item', schema: 'form'), data: [
            'nome' => 'Manteiga sem sal',
            'categoria_insumo_id' => CategoriaInsumo::firstWhere('nome', 'Ingrediente')->id,
            'unidade_base' => 'g',
        ])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(fn () => [
            'componentes.0.item' => 'insumo:'.Insumo::firstWhere('nome', 'Manteiga sem sal')->id,
            'componentes.0.unidade' => 'g',
        ]);

    expect(Insumo::firstWhere('nome', 'Manteiga sem sal')->embalagens()->exists())->toBeFalse();
});

it('na ficha, embalagem começada precisa vir completa', function () {
    Livewire::test(CreatePreparacao::class)
        ->fillForm(['componentes' => [['quantidade' => '230']]])
        ->callAction(TestAction::make('createOption')->schemaComponent('componentes.0.item', schema: 'form'), data: [
            'nome' => 'Manteiga sem sal',
            'categoria_insumo_id' => CategoriaInsumo::firstWhere('nome', 'Ingrediente')->id,
            'unidade_base' => 'g',
            'embalagem_nome' => 'Tablete',
        ])
        ->assertHasActionErrors(['quantidade_contida', 'unidade_contida']);
});

it('o colaborador não vê os + de insumo e embalagem', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    Livewire::test(CreateCompra::class)
        ->fillForm(['itens' => [['insumo_id' => $this->cafe->id]]])
        ->assertActionHidden(maisNaLinha('insumo_id'))
        ->assertActionHidden(maisNaLinha('embalagem_id'));
});

it('o + de embalagem só aparece com o insumo escolhido', function () {
    Livewire::test(CreateCompra::class)
        ->fillForm(['itens' => [['insumo_id' => null]]])
        ->assertActionHidden(maisNaLinha('embalagem_id'));
});

it('compara nome e marca da embalagem sem diferenciar marca vazia de nula', function () {
    $servico = app(CadastroInsumoService::class);
    $palito = Insumo::firstWhere('nome', 'Palito para café');

    expect($servico->embalagemExiste($palito, 'Pacote', null))->toBeTrue()
        ->and($servico->embalagemExiste($palito, 'Pacote', ''))->toBeTrue()
        ->and($servico->embalagemExiste($palito, 'Pacote', 'Gina'))->toBeFalse()
        ->and($servico->embalagemExiste($this->cafe, ' Pacote ', '3 Corações'))->toBeTrue();
});
