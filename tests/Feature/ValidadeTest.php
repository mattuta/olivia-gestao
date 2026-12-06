<?php

use App\Domain\Estoque\MotivoMovimento;
use App\Domain\Estoque\SituacaoValidade;
use App\Domain\Estoque\TipoEvento;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Validades;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Filament\Resources\Compras\Pages\CreateCompra;
use App\Filament\Widgets\ValidadesWidget;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Configuracao;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Models\MeioPagamento;
use App\Models\MovimentoEstoque;
use App\Models\User;
use App\Services\ValidadeService;
use App\Support\Perfil;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->actingAs($this->dono);
    $this->travelTo(now()->setDate(2026, 12, 6)->setTime(10, 0));

    $this->leite = Insumo::query()->create([
        'nome' => 'Leite integral',
        'categoria_insumo_id' => CategoriaInsumo::query()->firstOrCreate(['nome' => 'Ingrediente'])->id,
        'unidade_base' => 'ml',
    ]);
    $this->caixa = $this->leite->embalagens()->create(['nome' => 'Caixa', 'quantidade_contida' => '1', 'unidade_contida' => 'l']);
});

function comprarLeite(Insumo $leite, Embalagem $caixa, string $data, string $caixas, ?string $validade): CompraItem
{
    return Compra::query()->create(['data' => $data])->itens()->create([
        'insumo_id' => $leite->id,
        'embalagem_id' => $caixa->id,
        'qtd_embalagens' => $caixas,
        'preco_total' => '10.00',
        'validade' => $validade,
    ]);
}

it('sem compra com validade não há aviso e o Início fica como sempre', function () {
    comprarLeite($this->leite, $this->caixa, '2026-12-01', '2', null);

    expect(app(ValidadeService::class)->lotes())->toBe([]);

    expect(ValidadesWidget::canView())->toBeFalse();
    $this->get(Dashboard::getUrl())->assertOk();
});

it('mostra o que resta de cada compra e avisa o que vence em até 3 dias (caso 20.1)', function () {
    $antiga = comprarLeite($this->leite, $this->caixa, '2026-12-01', '2', '2026-12-06');
    $media = comprarLeite($this->leite, $this->caixa, '2026-12-03', '2', '2026-12-08');
    $nova = comprarLeite($this->leite, $this->caixa, '2026-12-05', '2', '2026-12-15');
    // saldo 6000 − 3500 = 2500 ml
    MovimentoEstoque::create(['insumo_id' => $this->leite->id, 'data' => '2026-12-05', 'tipo' => TipoEvento::Saida, 'quantidade' => '3500', 'motivo' => MotivoMovimento::ConsumoInterno]);

    $lotes = app(ValidadeService::class)->lotes();

    expect(array_map(fn ($linha) => [$linha['item']->id, (string) $linha['lote']->restante, $linha['lote']->situacao], $lotes))->toBe([
        [$media->id, '500.000', SituacaoValidade::Vencendo],
        [$nova->id, '2000.000', SituacaoValidade::Ok],
    ])->and(app(ValidadeService::class)->avisos())->toHaveCount(1);

    $this->get(Validades::getUrl())->assertOk()
        ->assertSee('Leite integral')
        ->assertSee('Vence em 2 dias')
        ->assertSee('≈ 0,5 Caixa', false)
        ->assertDontSee('nº '.$antiga->id.'<', false);

    expect(ValidadesWidget::canView())->toBeTrue();
    Livewire::test(ValidadesWidget::class)->assertSee('Ver validades')->assertSee('1 item vencido ou perto de vencer.')->assertSee('500 ml · validade 08/12/2026')->assertSee('Vence em 2 dias')->assertDontSee('Vence em 9 dias');
});

it('Já acabou tira da lista sem mexer no estoque', function () {
    $item = comprarLeite($this->leite, $this->caixa, '2026-12-01', '1', '2026-12-05');

    Livewire::test(Validades::class)
        ->assertSee('Venceu ontem')
        ->callAction('acabou', arguments: ['item' => $item->id])
        ->assertNotified('Saiu da lista');

    expect($item->fresh()->validade_encerrada_em)->not->toBeNull()
        ->and(MovimentoEstoque::query()->count())->toBe(0)
        ->and(app(ValidadeService::class)->lotes())->toBe([]);
});

it('Descartar lança a perda do que resta e tira da lista', function () {
    $item = comprarLeite($this->leite, $this->caixa, '2026-12-01', '2', '2026-12-04');
    MovimentoEstoque::create(['insumo_id' => $this->leite->id, 'data' => '2026-12-02', 'tipo' => TipoEvento::Saida, 'quantidade' => '1200', 'motivo' => MotivoMovimento::ConsumoInterno]);

    Livewire::test(Validades::class)
        ->callAction('descartar', arguments: ['item' => $item->id])
        ->assertNotified('Descartado: 800 ml de Leite integral');

    $perda = MovimentoEstoque::query()->where('motivo', MotivoMovimento::Perda)->sole();

    expect($perda->quantidade)->toBe('800.000')
        ->and($perda->tipo)->toBe(TipoEvento::Saida)
        ->and($perda->data->toDateString())->toBe('2026-12-06')
        ->and($perda->observacoes)->toBe("Vencimento: compra nº {$item->compra_id}, validade 04/12/2026")
        ->and($item->fresh()->validade_encerrada_em)->not->toBeNull()
        ->and(app(ValidadeService::class)->lotes())->toBe([]);
});

it('os dias de aviso vêm da configuração', function () {
    comprarLeite($this->leite, $this->caixa, '2026-12-05', '1', '2026-12-11');

    expect(app(ValidadeService::class)->avisos())->toBe([]);

    Configuracao::definir(Configuracao::VALIDADE_DIAS_AVISO, '5');

    expect(app(ValidadeService::class)->avisos())->toHaveCount(1);
});

it('grava a validade pelo formulário da compra', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateCompra::class)
        ->fillForm([
            'data' => '2026-12-06',
            'itens' => [[
                'insumo_id' => $this->leite->id,
                'embalagem_id' => $this->caixa->id,
                'qtd_embalagens' => '3',
                'modo_preco' => 'total',
                'preco_total' => '15.00',
                'validade' => '2026-12-20',
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect(CompraItem::query()->sole()->validade->toDateString())->toBe('2026-12-20');
});

it('o colaborador vê a tela e o aviso no PDV', function () {
    comprarLeite($this->leite, $this->caixa, '2026-12-01', '1', '2026-12-07');
    $colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
    $dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $dinheiro->id);

    $this->actingAs($colaborador)->get(Validades::getUrl(panel: 'admin'))->assertOk()->assertSee('Vence amanhã');

    Livewire::test(VenderPdv::class)
        ->assertSet('avisosValidade', ['Leite integral (vence amanhã)'])
        ->assertSee('Ver validades');
});
