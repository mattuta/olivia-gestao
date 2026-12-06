<?php

use App\Domain\Estoque\SituacaoValidade;
use App\Filament\Pages\ProducaoDoDia;
use App\Filament\Pages\Validades;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Filament\Resources\Produtos\Pages\EditProduto;
use App\Filament\Widgets\ValidadesWidget;
use App\Models\Configuracao;
use App\Models\LoteProducao;
use App\Models\MeioPagamento;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Models\User;
use App\Services\ValidadeService;
use App\Support\Perfil;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono, 'name' => 'Ana']);
    $this->actingAs($this->dono);
    $this->travelTo(now()->setDate(2026, 12, 6)->setTime(9, 0));
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);

    $this->bolo = Produto::query()->create(['nome' => 'Bolo de cenoura (fatia)', 'preco_venda' => '8.00', 'cmv_alvo' => '0.30', 'validade_dias' => 3, 'producao_antecipada' => true]);
    $this->cafe = Preparacao::query()->where('nome', 'like', 'Café coado%')->firstOrFail();
});

it('o prazo da ficha preenche a validade e a lista mostra o lote (caso 20.2)', function () {
    expect(ValidadeService::validadePadrao($this->bolo, '2026-12-06'))->toBe('2026-12-09')
        ->and(ValidadeService::validadePadrao($this->cafe, '2026-12-06'))->toBeNull();

    Livewire::test(Validades::class)
        ->mountAction('registrarProducao')
        ->setActionData(['item' => 'produto:'.$this->bolo->id])
        ->assertActionDataSet(['feito_em' => '2026-12-06', 'validade' => '2026-12-09'])
        ->setActionData(['quantidade' => '12', 'observacao' => 'sem cobertura'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Registrado: Bolo de cenoura (fatia), validade 09/12/2026');

    $lote = LoteProducao::query()->sole();

    expect($lote->item)->toBeInstanceOf(Produto::class)
        ->and($lote->nome)->toBe('Bolo de cenoura (fatia)')
        ->and($lote->quantidade)->toBe('12.000')
        ->and($lote->unidade)->toBe('un')
        ->and($lote->user_id)->toBe($this->dono->id);

    // 3 dias: ainda fora do aviso de 3 dias? 09/12 − 06/12 = 3 → vencendo
    [$feito] = app(ValidadeService::class)->feitos();
    expect($feito['dias'])->toBe(3)->and($feito['situacao'])->toBe(SituacaoValidade::Vencendo);

    Livewire::test(Validades::class)->assertSee('Bolo de cenoura (fatia)')->assertSee('sem cobertura')->assertSee('12 un')->assertSee('Vence em 3 dias');
});

it('preparação sem prazo: a validade é informada, na unidade do rendimento', function () {
    Livewire::test(Validades::class)
        ->callAction('registrarProducao', data: [
            'item' => 'preparacao:'.$this->cafe->id,
            'quantidade' => '2',
            'feito_em' => '2026-12-06',
            'validade' => '2026-12-06',
        ])
        ->assertHasNoActionErrors();

    $lote = LoteProducao::query()->sole();

    expect($lote->item_type)->toBe('preparacao')
        ->and($lote->unidade)->toBe($this->cafe->rendimento_unidade->value)
        ->and(app(ValidadeService::class)->feitos()[0]['situacao'])->toBe(SituacaoValidade::VenceHoje);
});

it('não aceita validade antes do dia em que foi feito', function () {
    Livewire::test(Validades::class)
        ->callAction('registrarProducao', data: ['item' => 'produto:'.$this->bolo->id, 'feito_em' => '2026-12-06', 'validade' => '2026-12-05'])
        ->assertHasActionErrors(['validade' => 'after_or_equal']);

    expect(LoteProducao::query()->count())->toBe(0);
});

it('Acabou e Descartado tiram da lista e dos avisos', function () {
    $servico = app(ValidadeService::class);
    $vencido = $servico->registrar('produto:'.$this->bolo->id, null, '2026-12-01', '2026-12-04');
    $hoje = $servico->registrar('produto:'.$this->bolo->id, '6', '2026-12-04', '2026-12-06');

    expect(array_map(fn ($aviso) => [$aviso->nome, $aviso->situacao, $aviso->detalhe], $servico->avisos()))->toBe([
        ['Bolo de cenoura (fatia)', SituacaoValidade::Vencido, 'feito em 01/12'],
        ['Bolo de cenoura (fatia)', SituacaoValidade::VenceHoje, '6 un · feito em 04/12'],
    ]);

    Livewire::test(Validades::class)
        ->callAction('descartadoLote', arguments: ['lote' => $vencido->id])
        ->assertNotified('Marcado como descartado')
        ->callAction('acabouLote', arguments: ['lote' => $hoje->id])
        ->assertNotified('Saiu da lista');

    expect($vencido->fresh()->descartado)->toBeTrue()
        ->and($hoje->fresh()->descartado)->toBeFalse()
        ->and($hoje->fresh()->encerrado_em)->not->toBeNull()
        ->and($servico->feitos())->toBe([])
        ->and($servico->avisos())->toBe([]);
});

it('os lotes feitos entram no Início e no PDV', function () {
    app(ValidadeService::class)->registrar('produto:'.$this->bolo->id, '12', '2026-12-05', '2026-12-07');
    $dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $dinheiro->id);

    Livewire::test(ValidadesWidget::class)->assertSee('Bolo de cenoura (fatia)')->assertSee('12 un · feito em 05/12 · validade 07/12/2026');
    Livewire::test(VenderPdv::class)->assertSet('avisosValidade', ['Bolo de cenoura (fatia) (vence amanhã)']);
});

it('imprime a etiqueta sem o rodapé fiscal, só com login', function () {
    $lote = app(ValidadeService::class)->registrar('produto:'.$this->bolo->id, '12', '2026-12-06', '2026-12-09', 'sem glúten');

    $this->get(route('etiqueta', ['lote' => $lote]))->assertOk()
        ->assertSee('BOLO DE CENOURA (FATIA)')
        ->assertSee('sem glúten')
        ->assertSee('06/12/2026')
        ->assertSee('09/12/2026')
        ->assertSee('Ana')
        ->assertDontSee('NÃO É DOCUMENTO FISCAL');

    auth()->logout();
    $this->get(route('etiqueta', ['lote' => $lote]))->assertRedirect(filament()->getPanel('admin')->getLoginUrl());
});

it('o prazo é editado na ficha e a Produção do dia tem o atalho', function () {
    Livewire::test(EditProduto::class, ['record' => $this->bolo->id])
        ->fillForm(['validade_dias' => 4])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->bolo->fresh()->validade_dias)->toBe(4);

    $this->get(ProducaoDoDia::getUrl())->assertOk()->assertSee(Validades::urlRegistrar('produto:'.$this->bolo->id));

    // o atalho (?action=registrarProducao&actionArguments[item]=…) abre o formulário já com a ficha e a validade pelo prazo novo
    expect(urldecode(Validades::urlRegistrar('produto:'.$this->bolo->id)))->toContain('action=registrarProducao&actionArguments[item]=produto:'.$this->bolo->id);

    Livewire::test(Validades::class)
        ->mountAction('registrarProducao', ['item' => 'produto:'.$this->bolo->id])
        ->assertActionDataSet(['item' => 'produto:'.$this->bolo->id, 'validade' => '2026-12-10']);
});
