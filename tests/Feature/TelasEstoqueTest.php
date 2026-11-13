<?php

use App\Filament\Pages\CmvReal;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\SaldoEstoque;
use App\Filament\Resources\Inventarios\Pages\CreateInventario;
use App\Filament\Resources\Inventarios\Pages\EditInventario;
use App\Filament\Resources\Inventarios\Pages\ListInventarios;
use App\Filament\Resources\MovimentosEstoque\Pages\ManageMovimentosEstoque;
use App\Models\Compra;
use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\Insumo;
use App\Models\Inventario;
use App\Models\MovimentoEstoque;
use App\Models\User;
use App\Services\EstoqueService;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    // As compras do seeder ficam com a data de hoje: 20/11/2026
    $this->travelTo('2026-11-20 10:00');
    $this->actingAs(User::factory()->create());
    $this->seed(InsumosSeeder::class);
    $this->acucar = Insumo::query()->where('nome', 'Açúcar cristal branco sachê 5g')->firstOrFail();
    $this->caixa = $this->acucar->embalagens()->firstWhere('nome', 'Caixa');
    $this->cafe = Insumo::query()->where('nome', 'Café Estrada Real')->firstOrFail();
});

function contarEFechar(string $data, array $linhas): Inventario
{
    $inventario = Inventario::query()->create(['data' => $data]);

    foreach ($linhas as $linha) {
        $inventario->itens()->create($linha);
    }

    app(EstoqueService::class)->fechar($inventario);

    return $inventario;
}

it('abre o inventário novo com uma linha por insumo ativo, na embalagem padrão', function () {
    Livewire::test(CreateInventario::class)
        ->assertSet('data.itens', fn (array $itens) => count($itens) === Insumo::query()->where('ativo', true)->count()
            && collect($itens)->firstWhere('insumo_id', $this->acucar->id)['embalagem_id'] === $this->acucar->embalagens()->where('padrao_compra', true)->value('id'));
});

it('conta por embalagem, mostra o total e ignora linhas em branco (caso 8.4)', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateInventario::class)
        ->fillForm([
            'data' => '2026-11-20',
            'itens' => [
                ['insumo_id' => $this->acucar->id, 'embalagem_id' => $this->caixa->id, 'quantidade' => '2'],
                ['insumo_id' => $this->acucar->id, 'embalagem_id' => null, 'quantidade' => '37'],
                ['insumo_id' => $this->cafe->id, 'embalagem_id' => null, 'quantidade' => null],
            ],
        ])
        ->assertSee('= 800 un')
        ->assertSee('1 insumo(s) contado(s): Açúcar cristal branco sachê 5g 837 un')
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $inventario = Inventario::query()->sole();

    expect($inventario->itens()->count())->toBe(2)
        ->and($inventario->itens()->pluck('quantidade_base')->all())->toEqualCanonicalizing(['800.000', '37.000']);
});

it('não aceita dois inventários na mesma data', function () {
    Inventario::query()->create(['data' => '2026-11-20']);

    Livewire::test(CreateInventario::class)
        ->fillForm(['data' => '2026-11-20', 'itens' => []])
        ->call('create')
        ->assertHasFormErrors(['data']);
});

it('fecha e reabre o inventário pela tela', function () {
    $inventario = Inventario::query()->create(['data' => '2026-11-20']);
    $inventario->itens()->create(['insumo_id' => $this->acucar->id, 'embalagem_id' => $this->caixa->id, 'quantidade' => '1']);

    Livewire::test(EditInventario::class, ['record' => $inventario->getRouteKey()])
        ->assertActionHidden('reabrir')
        ->callAction('fechar')
        ->assertNotified('Inventário fechado');

    expect($inventario->fresh()->fechado())->toBeTrue()
        ->and($inventario->itens()->value('custo_unitario_base'))->toBe('0.049500');

    Livewire::test(EditInventario::class, ['record' => $inventario->getRouteKey()])
        ->assertActionHidden('fechar')
        ->assertActionHidden('delete')
        ->callAction('reabrir');

    expect($inventario->fresh()->fechado())->toBeFalse();

    Livewire::test(ListInventarios::class)->assertCanSeeTableRecords([$inventario]);
});

it('avisa ao fechar inventário sem contagem', function () {
    $inventario = Inventario::query()->create(['data' => '2026-11-20']);

    Livewire::test(EditInventario::class, ['record' => $inventario->getRouteKey()])
        ->callAction('fechar')
        ->assertNotified('Conte pelo menos um insumo antes de fechar o inventário.');

    expect($inventario->fresh()->fechado())->toBeFalse();
});

it('lança saída avulsa e mostra saldo e extrato', function () {
    contarEFechar('2026-11-20', [['insumo_id' => $this->acucar->id, 'embalagem_id' => $this->caixa->id, 'quantidade' => '2']]);
    $this->travelTo('2026-11-21 10:00');

    Livewire::test(ManageMovimentosEstoque::class)
        ->callAction(CreateAction::class, data: [
            'data' => '2026-11-21',
            'tipo' => 'saida',
            'insumo_id' => $this->acucar->id,
            'quantidade' => '30',
            'motivo' => 'perda',
        ])
        ->assertHasNoActionErrors();

    expect(MovimentoEstoque::query()->sole()->quantidade)->toBe('30.000');

    // 800 contados − 30 de perda = 770 un × 0,0495 = 38,115
    Livewire::test(SaldoEstoque::class)
        ->assertSee('770 un')
        ->assertSee('R$ 38,12')
        ->set('insumo', (string) $this->acucar->id)
        ->assertSee('Extrato — Açúcar cristal branco sachê 5g')
        ->assertSee('Perda / vencimento')
        ->assertSee('Inventário de 20/11/2026');
});

it('mostra o CMV real entre dois inventários com os avisos de conferência', function () {
    // Inicial (20/11, depois das compras do seeder): 400 un × 0,0495 + 100 g × 0,04398 = 24,198
    contarEFechar('2026-11-20', [
        ['insumo_id' => $this->acucar->id, 'embalagem_id' => $this->caixa->id, 'quantidade' => '1'],
        ['insumo_id' => $this->cafe->id, 'quantidade' => '100'],
    ]);
    $this->travelTo('2026-11-25 10:00');
    // Final (25/11): só o açúcar (19,80); o café não foi contado → consumo 24,198 − 19,80 = 4,398 sobre 200,00
    contarEFechar('2026-11-25', [['insumo_id' => $this->acucar->id, 'embalagem_id' => $this->caixa->id, 'quantidade' => '1']]);
    FechamentoDiario::query()->create(['data' => '2026-11-22', 'faturamento_total' => '200.00']);

    Livewire::test(CmvReal::class)
        ->assertSet('inicial', (string) Inventario::query()->whereDate('data', '2026-11-20')->value('id'))
        ->assertSee('R$ 24,20')
        ->assertSee('R$ 19,80')
        ->assertSee('R$ 4,40')
        ->assertSee('2,2%')
        ->assertSee('Não contados no inventário final')
        ->assertSee('CMV teórico indisponível');
});

it('pede dois inventários fechados para o CMV real', function () {
    Livewire::test(CmvReal::class)->assertSee('dois inventários fechados');
});

it('troca a política de custo para média ponderada e recalcula os insumos', function () {
    // 1500 g a 0,04398 → perda de 500 g → compra 500 g por 30,00 (média 0,04932)
    MovimentoEstoque::query()->create(['insumo_id' => $this->cafe->id, 'data' => '2026-11-20', 'tipo' => 'saida', 'quantidade' => '500', 'motivo' => 'perda']);
    $this->travelTo('2026-11-21 10:00');
    Compra::query()->create(['data' => '2026-11-21'])->itens()->create([
        'insumo_id' => $this->cafe->id,
        'embalagem_id' => $this->cafe->embalagens()->value('id'),
        'qtd_embalagens' => '1',
        'preco_total' => '30.00',
    ]);

    expect($this->cafe->fresh()->custo_unitario_atual)->toBe('0.060000');

    Livewire::test(ConfiguracaoFinanceira::class)
        ->assertFormSet(['politica_custo' => 'ultima_compra'])
        ->fillForm(['politica_custo' => 'media_ponderada'])
        ->call('salvar')
        ->assertHasNoFormErrors();

    expect(Configuracao::valor(Configuracao::POLITICA_CUSTO))->toBe('media_ponderada')
        ->and($this->cafe->fresh()->custo_unitario_atual)->toBe('0.049320');
});
