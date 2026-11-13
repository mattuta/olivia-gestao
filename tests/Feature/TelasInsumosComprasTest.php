<?php

use App\Filament\Resources\Compras\Pages\CreateCompra;
use App\Filament\Resources\Compras\Pages\EditCompra;
use App\Filament\Resources\Compras\Pages\ListCompras;
use App\Filament\Resources\Insumos\Pages\CreateInsumo;
use App\Filament\Resources\Insumos\Pages\EditInsumo;
use App\Filament\Resources\Insumos\Pages\ListInsumos;
use App\Filament\Resources\Insumos\RelationManagers\EmbalagensRelationManager;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Insumo;
use App\Models\User;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed(InsumosSeeder::class);
});

function insumoPorNome(string $nome): Insumo
{
    return Insumo::query()->where('nome', $nome)->firstOrFail();
}

it('lista insumos com custo e aviso de custo incompleto', function () {
    Livewire::test(ListInsumos::class)
        ->assertOk()
        ->assertSee('R$ 0,043980 / g')
        ->assertSee('custo incompleto')
        ->assertSee('1 Caixa = 400 Sachês = 400 un');
});

it('cria insumo com a embalagem sugerida pelo nome (caso 1.13)', function () {
    Livewire::test(CreateInsumo::class)
        ->fillForm([
            'nome' => 'Mexedor de madeira CX 500 UN',
            'categoria_insumo_id' => CategoriaInsumo::firstWhere('nome', 'Descartável')->id,
            'unidade_base' => 'un',
        ])
        ->assertSee('Caixa = 500 un')
        ->call('create')
        ->assertHasNoFormErrors();

    $embalagem = insumoPorNome('Mexedor de madeira CX 500 UN')->embalagens()->sole();

    expect($embalagem->conteudo_base)->toBe('500.000')
        ->and($embalagem->padrao_compra)->toBeTrue();
});

it('cria embalagem que contém outra e mostra a frase de conferência', function () {
    $guardanapo = insumoPorNome('Guardanapo papel 24x22 folha simples');
    $pacote = $guardanapo->embalagens()->firstWhere('nome', 'Pacote');

    Livewire::test(EmbalagensRelationManager::class, ['ownerRecord' => $guardanapo, 'pageClass' => EditInsumo::class])
        ->mountTableAction(CreateAction::class)
        ->fillForm(['nome' => 'Fardo', 'tipo_conteudo' => 'embalagem', 'quantidade_contida' => '10', 'embalagem_filha_id' => $pacote->id])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    $fardo = $guardanapo->embalagens()->firstWhere('nome', 'Fardo');

    expect($fardo->conteudo_base)->toBe('500.000')
        ->and($fardo->unidade_contida)->toBeNull()
        ->and($fardo->fraseConferencia())->toBe('1 Fardo = 10 Pacotes = 500 un');
});

it('bloqueia ciclo de embalagens no formulário (caso 1.12)', function () {
    $acucar = insumoPorNome('Açúcar cristal branco sachê 5g');
    $sache = $acucar->embalagens()->firstWhere('nome', 'Sachê');
    $caixa = $acucar->embalagens()->firstWhere('nome', 'Caixa');

    Livewire::test(EmbalagensRelationManager::class, ['ownerRecord' => $acucar, 'pageClass' => EditInsumo::class])
        ->mountTableAction(EditAction::class, $sache)
        ->fillForm(['tipo_conteudo' => 'embalagem', 'embalagem_filha_id' => $caixa->id, 'quantidade_contida' => '1'])
        ->callMountedTableAction()
        ->assertHasTableActionErrors(['embalagem_filha_id']);

    expect($sache->fresh()->unidade_contida?->value)->toBe('un');
});

it('registra compra com preço por embalagem e mostra a prévia (caso 1.9)', function () {
    $acucar = insumoPorNome('Açúcar cristal branco sachê 5g');
    $caixa = $acucar->embalagens()->firstWhere('nome', 'Caixa');
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCompra::class)
        ->fillForm([
            // Mesma data da compra do seeder (hoje): vira a última compra pelo desempate do maior id.
            'data' => now()->toDateString(),
            'itens' => [[
                'insumo_id' => $acucar->id,
                'embalagem_id' => $caixa->id,
                'qtd_embalagens' => '2',
                'modo_preco' => 'embalagem',
                'preco_total' => '25.00',
            ]],
        ])
        ->assertSee('= 800 un a R$ 0,062500/un (total R$ 50,00)')
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $item = Compra::query()->latest('id')->first()->itens()->sole();

    expect($item->preco_total)->toBe('50.00')
        ->and($item->custo_unitario_base)->toBe('0.062500')
        ->and($acucar->fresh()->custo_unitario_atual)->toBe('0.062500');
});

it('bloqueia compra com quantidade zero no formulário (caso 1.7)', function () {
    $cafe = insumoPorNome('Café Estrada Real');
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCompra::class)
        ->fillForm([
            'data' => '2026-11-12',
            'itens' => [[
                'insumo_id' => $cafe->id,
                'embalagem_id' => $cafe->embalagens()->first()->id,
                'qtd_embalagens' => '0',
                'modo_preco' => 'total',
                'preco_total' => '30',
            ]],
        ])
        ->call('create')
        ->assertHasFormErrors(['itens.0.qtd_embalagens']);

    $undoRepeaterFake();
});

it('bloqueia compra com embalagem pendente no formulário (caso 1.11)', function () {
    $palito = insumoPorNome('Palito para café');
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCompra::class)
        ->fillForm([
            'data' => '2026-11-12',
            'itens' => [[
                'insumo_id' => $palito->id,
                'embalagem_id' => $palito->embalagens()->first()->id,
                'qtd_embalagens' => '1',
                'modo_preco' => 'total',
                'preco_total' => '17.40',
            ]],
        ])
        ->call('create')
        ->assertHasFormErrors(['itens.0.embalagem_id']);

    $undoRepeaterFake();

    expect($palito->fresh()->custoIncompleto())->toBeTrue();
});

it('abre a lista e a edição de compras', function () {
    Livewire::test(ListCompras::class)->assertOk()->assertSee('R$ 437,43');

    Livewire::test(EditCompra::class, ['record' => Compra::first()->getRouteKey()])->assertOk();
});
