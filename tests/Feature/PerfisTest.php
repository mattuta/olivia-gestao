<?php

use App\Filament\Pages\Backups;
use App\Filament\Pages\CmvReal;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\PainelCmv;
use App\Filament\Pages\PainelMes;
use App\Filament\Pages\PlanejarCardapio;
use App\Filament\Pages\ProducaoDoDia;
use App\Filament\Pages\Receitas;
use App\Filament\Resources\Compras\CompraResource;
use App\Filament\Resources\ContasFixas\ContaFixaResource;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Filament\Resources\FechamentosDiarios\Pages\ListFechamentosDiarios;
use App\Filament\Resources\Insumos\InsumoResource;
use App\Filament\Resources\Inventarios\InventarioResource;
use App\Filament\Resources\Inventarios\Pages\EditInventario;
use App\Filament\Resources\MovimentosEstoque\MovimentoEstoqueResource;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Filament\Resources\RegistrosAtividade\RegistroAtividadeResource;
use App\Filament\Resources\Usuarios\Pages\ManageUsuarios;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Filament\Widgets\AlertasWidget;
use App\Filament\Widgets\HojeWidget;
use App\Filament\Widgets\MesWidget;
use App\Models\FechamentoDiario;
use App\Models\Inventario;
use App\Models\Produto;
use App\Models\User;
use App\Support\Perfil;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\CreateAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-11-20 10:00');
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
});

it('o colaborador acessa só o dia a dia', function () {
    $this->actingAs($this->colaborador);

    foreach ([
        Dashboard::getUrl(), Receitas::getUrl(), ProducaoDoDia::getUrl(),
        FechamentoDiarioResource::getUrl('index'), FechamentoDiarioResource::getUrl('create'),
        CompraResource::getUrl('index'), CompraResource::getUrl('create'),
        InventarioResource::getUrl('index'), InventarioResource::getUrl('create'),
        MovimentoEstoqueResource::getUrl('index'),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    foreach ([
        InsumoResource::getUrl('index'), ProdutoResource::getUrl('index'), ContaFixaResource::getUrl('index'),
        ConfiguracaoFinanceira::getUrl(), PainelCmv::getUrl(), PainelMes::getUrl(), CmvReal::getUrl(),
        PlanejarCardapio::getUrl(), Backups::getUrl(), UsuarioResource::getUrl('index'), RegistroAtividadeResource::getUrl('index'),
    ] as $url) {
        $this->get($url)->assertForbidden();
    }

    expect(HojeWidget::canView())->toBeTrue()
        ->and(MesWidget::canView())->toBeFalse()
        ->and(AlertasWidget::canView())->toBeFalse();
});

it('o dono acessa tudo', function () {
    $this->actingAs($this->dono);

    foreach ([InsumoResource::getUrl('index'), ConfiguracaoFinanceira::getUrl(), UsuarioResource::getUrl('index'), RegistroAtividadeResource::getUrl('index'), Receitas::getUrl()] as $url) {
        $this->get($url)->assertOk();
    }

    expect(MesWidget::canView())->toBeTrue();
});

it('o colaborador lança e corrige só hoje e ontem e não exclui', function () {
    $hoje = FechamentoDiario::query()->create(['data' => '2026-11-20', 'faturamento_total' => '300']);
    $ontem = FechamentoDiario::query()->create(['data' => '2026-11-19', 'faturamento_total' => '250']);
    $antigo = FechamentoDiario::query()->create(['data' => '2026-11-15', 'faturamento_total' => '200']);

    $this->actingAs($this->colaborador);

    $this->get(FechamentoDiarioResource::getUrl('edit', ['record' => $ontem]))->assertOk();
    // fora da consulta do colaborador: nem aparece (404)
    $this->get(FechamentoDiarioResource::getUrl('edit', ['record' => $antigo]))->assertNotFound();

    Livewire::test(ListFechamentosDiarios::class)
        ->assertCanSeeTableRecords([$hoje, $ontem])
        ->assertCanNotSeeTableRecords([$antigo]);

    expect(FechamentoDiarioResource::canDelete($hoje))->toBeFalse()
        ->and(FechamentoDiarioResource::canEdit($antigo))->toBeFalse();

    $this->actingAs($this->dono);
    expect(FechamentoDiarioResource::canEdit($antigo))->toBeTrue()
        ->and(FechamentoDiarioResource::canDelete($antigo))->toBeTrue();
});

it('o colaborador conta o inventário mas não fecha', function () {
    $inventario = Inventario::query()->create(['data' => '2026-11-20']);

    $this->actingAs($this->colaborador);
    Livewire::test(EditInventario::class, ['record' => $inventario->getRouteKey()])
        ->assertActionHidden('fechar')
        ->assertActionHidden('delete');

    $this->actingAs($this->dono);
    Livewire::test(EditInventario::class, ['record' => $inventario->getRouteKey()])
        ->assertActionVisible('fechar');
});

it('mostra a receita sem custo nem preço', function () {
    $this->actingAs($this->colaborador);
    $produto = Produto::firstWhere('nome', 'Café coado 100 ml');

    Livewire::test(Receitas::class)
        ->call('abrir', 'produto:'.$produto->id)
        ->assertSee('Café coado (lote)')
        ->assertSee('100 ml')
        ->assertSee('Modo de preparo')
        ->assertDontSee('R$')
        ->call('abrir', 'preparacao:'.$produto->componentes()->where('item_type', 'preparacao')->value('item_id'))
        ->assertSee('Lote rende 2 l')
        ->assertSee('150 g');
});

it('usuário desativado não entra', function () {
    $this->colaborador->update(['ativo' => false]);

    $this->actingAs($this->colaborador)->get(Dashboard::getUrl())->assertForbidden();
});

it('cadastra colaborador e protege o último dono', function () {
    $this->actingAs($this->dono);
    $this->colaborador->delete();

    Livewire::test(ManageUsuarios::class)
        ->callAction(CreateAction::class, data: ['name' => 'Bia', 'email' => 'bia@olivia.test', 'password' => 'senha-forte-1'])
        ->assertHasNoActionErrors();

    expect(User::firstWhere('email', 'bia@olivia.test')->perfil)->toBe(Perfil::Colaborador);

    Livewire::test(ManageUsuarios::class)
        ->callTableAction('edit', $this->dono, data: ['perfil' => 'colaborador'])
        ->assertHasTableActionErrors(['perfil']);

    Livewire::test(ManageUsuarios::class)
        ->callTableAction('edit', $this->dono, data: ['ativo' => false])
        ->assertHasTableActionErrors(['ativo']);

    expect(fn () => $this->dono->update(['perfil' => Perfil::Colaborador]))->toThrow(LogicException::class)
        ->and($this->dono->fresh()->ehDono())->toBeTrue();
});
