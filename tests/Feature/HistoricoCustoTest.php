<?php

use App\Filament\Resources\Compras\Pages\CreateCompra;
use App\Filament\Resources\Insumos\Pages\EditInsumo;
use App\Filament\Resources\Insumos\Widgets\HistoricoCustoChart;
use App\Filament\Resources\Insumos\Widgets\HistoricoCustoTabela;
use App\Filament\Widgets\AlertasWidget;
use App\Models\Compra;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Models\User;
use App\Services\CustoInsumoService;
use App\Services\HistoricoCustoService;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-11-20 10:00');
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

function cafeHistorico(): Insumo
{
    return Insumo::query()->where('nome', 'Café Estrada Real')->firstOrFail();
}

/** Compra do caso 3.3: 1 Pacote (500 g) por R$ 30,00 → 0,060000/g (+36,4% sobre 0,043980). */
function compraCafeMaisCara(string $data = '2026-11-21'): Compra
{
    $compra = Compra::query()->create(['data' => $data]);
    $compra->itens()->create([
        'insumo_id' => cafeHistorico()->id,
        'embalagem_id' => cafeHistorico()->embalagens()->first()->id,
        'qtd_embalagens' => '1',
        'preco_total' => '30.00',
    ]);

    return $compra;
}

it('alerta a alta do café e aponta o produto que passou do CMV alvo', function () {
    compraCafeMaisCara();
    $this->travelTo('2026-11-22');

    $altas = app(HistoricoCustoService::class)->altasRecentes();

    expect($altas)->toHaveCount(1)
        ->and((string) $altas[0]['ponto']->variacao)->toBe('0.364256')
        ->and(collect($altas[0]['produtos'])->pluck('nome')->all())->toBe(['Café coado 100 ml'])
        ->and(HistoricoCustoService::mensagem($altas[0]))
        ->toBe('Café Estrada Real subiu 36,4% na compra de 21/11 (R$ 43,98 → R$ 60,00/kg). Passou do CMV alvo: Café coado 100 ml.');

    Livewire::test(AlertasWidget::class)->assertSee('Café Estrada Real subiu 36,4%');
});

it('não alerta abaixo do limite, com o alerta desligado ou depois de 30 dias', function () {
    compraCafeMaisCara();
    $servico = app(HistoricoCustoService::class);

    Configuracao::definir(Configuracao::ALERTA_ALTA_INSUMO, '0.50');
    expect($servico->altasRecentes('2026-11-22'))->toBe([]);

    Configuracao::definir(Configuracao::ALERTA_ALTA_INSUMO, '0');
    expect($servico->altasRecentes('2026-11-22'))->toBe([]);

    Configuracao::definir(Configuracao::ALERTA_ALTA_INSUMO, '0.10');
    expect($servico->altasRecentes('2026-12-21'))->toHaveCount(1)
        ->and($servico->altasRecentes('2026-12-22'))->toBe([]);
});

it('avisa ao salvar a compra mais cara', function () {
    $cafe = cafeHistorico();

    Livewire::test(CreateCompra::class)
        ->fillForm([
            'data' => now()->toDateString(),
            'itens' => [[
                'insumo_id' => $cafe->id,
                'embalagem_id' => $cafe->embalagens()->first()->id,
                'qtd_embalagens' => '1',
                'modo_preco' => 'total',
                'preco_total' => '30.00',
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified('Insumo mais caro');
});

it('mostra o histórico de compras na tela do insumo', function () {
    compraCafeMaisCara();

    Livewire::test(EditInsumo::class, ['record' => cafeHistorico()->getRouteKey()])->assertOk();

    Livewire::test(HistoricoCustoTabela::class, ['record' => cafeHistorico()])
        ->assertSee('R$ 43,98')
        ->assertSee('R$ 60,00')
        ->assertSee('+36,4%')
        ->assertSee('1 × Pacote')
        ->assertDontSee('Médio (estoque)');

    Livewire::test(HistoricoCustoChart::class, ['record' => cafeHistorico()])
        ->assertOk()
        ->assertSee('Custo por compra (R$/kg)');
});

it('mostra o custo médio depois de cada compra na média ponderada', function () {
    compraCafeMaisCara();
    Configuracao::definir(Configuracao::POLITICA_CUSTO, 'media_ponderada');
    app(CustoInsumoService::class)->recalcularTudo();

    $historico = app(HistoricoCustoService::class)->historico(cafeHistorico());

    // (65,97 + 30,00) ÷ 2000 g
    expect((string) $historico[1]['media'])->toBe('0.047985')
        ->and(cafeHistorico()->custo_unitario_atual)->toBe('0.047985');

    Livewire::test(HistoricoCustoTabela::class, ['record' => cafeHistorico()])
        ->assertSee('Médio (estoque)')
        ->assertSee('R$ 47,99');
});
