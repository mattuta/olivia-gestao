<?php

use App\Domain\Vendas\VendaInvalida;
use App\Filament\Pdv\Pages\ContaMesaPdv;
use App\Filament\Pdv\Pages\MesasPdv;
use App\Filament\Resources\Mesas\MesaResource;
use App\Filament\Resources\Mesas\Pages\ManageMesas;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\Mesa;
use App\Models\Produto;
use App\Models\User;
use App\Models\Venda;
use App\Services\CaixaService;
use App\Services\MesaService;
use App\Services\SalaoService;
use App\Support\Perfil;
use Livewire\Livewire;

/** Fase 19d: mapa do salão com as mesas 1 a 6 (Salão) e Varanda 1. */
beforeEach(function () {
    $this->travelTo('2026-12-03 18:30');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
    $this->actingAs($this->dono);

    $this->cafe = Produto::create(['nome' => 'Café coado 100 ml', 'preco_venda' => '3.25', 'cmv_alvo' => '0.30']);
    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);

    $this->caixa = app(CaixaService::class)->abrir('100.00');
    $this->mesas = app(MesaService::class);
    $this->salao = app(SalaoService::class);
});

function criarSalao(object $teste): void
{
    $teste->salao->criarEmLote(1, 6, 'Salão', 4);
    Mesa::create(['numero' => 'Varanda 1', 'area' => 'Varanda']);
}

function situacoes(SalaoService $salao): array
{
    return collect($salao->mapa()['areas'])->pluck('mesas')->flatten(1)
        ->mapWithKeys(fn (array $item) => [$item['mesa']->numero => $item['situacao']->value])->all();
}

it('cria as mesas de 1 a N sem repetir e na ordem (19.19)', function () {
    criarSalao($this);

    expect($this->salao->criarEmLote(1, 8))->toBe(['7', '8'])
        ->and(Mesa::orderBy('ordem')->pluck('numero')->all())->toBe(['1', '2', '3', '4', '5', '6', 'Varanda 1', '7', '8'])
        ->and(Mesa::where('numero', '3')->sole()->only(['area', 'lugares']))->toBe(['area' => 'Salão', 'lugares' => 4])
        ->and(fn () => Mesa::create(['numero' => 'varanda  1']))->toThrow(VendaInvalida::class, 'Já existe a mesa varanda 1');
});

it('mapa: livre, ocupada, reservada e a conta fora do mapa (19.20)', function () {
    criarSalao($this);
    $this->mesas->abrir($this->caixa, '2');
    $this->mesas->abrir($this->caixa, 'Balcão alto');
    $this->salao->reservar(Mesa::where('numero', '4')->sole(), 'Joana', '19:30', '6 pessoas');

    $mapa = $this->salao->mapa();

    expect(situacoes($this->salao))->toBe(['1' => 'livre', '2' => 'ocupada', '3' => 'livre', '4' => 'reservada', '5' => 'livre', '6' => 'livre', 'Varanda 1' => 'livre'])
        ->and(array_column($mapa['areas'], 'nome'))->toBe(['Salão', 'Varanda'])
        ->and(array_map(fn (Venda $conta) => $conta->mesa, $mapa['avulsas']))->toBe(['Balcão alto'])
        ->and($mapa['contagem'])->toBe(['livre' => 5, 'ocupada' => 1, 'reservada' => 1]);

    // mesa inativa sai do mapa; a conta dela (se houver) aparece fora do mapa
    Mesa::where('numero', '2')->sole()->update(['ativo' => false]);
    expect(array_map(fn (Venda $conta) => $conta->mesa, $this->salao->mapa()['avulsas']))->toBe(['2', 'Balcão alto']);
});

it('a reserva é só do dia e acaba quando a conta abre (19.21)', function () {
    criarSalao($this);
    $quatro = Mesa::where('numero', '4')->sole();
    $this->salao->reservar($quatro, '  Joana  ', '19:30');

    expect($quatro->refresh()->reserva_nome)->toBe('Joana')
        ->and($quatro->reserva_em->format('Y-m-d H:i'))->toBe('2026-12-03 19:30');

    // abrir a conta da mesa reservada acaba com a reserva
    $this->mesas->abrir($this->caixa, '4');
    expect($quatro->refresh()->reserva_em)->toBeNull()
        ->and(situacoes($this->salao)['4'])->toBe('ocupada');

    // mesa ocupada não pode ser reservada
    expect(fn () => $this->salao->reservar($quatro, 'Pedro', '20:00'))->toThrow(VendaInvalida::class, 'conta aberta');

    // a reserva de hoje vira livre amanhã
    $this->salao->reservar(Mesa::where('numero', '5')->sole(), 'Pedro', '21:00');
    $this->travelTo('2026-12-04 09:00');
    expect(situacoes($this->salao)['5'])->toBe('livre');
});

it('mesa com conta aberta não muda de número nem é excluída', function () {
    criarSalao($this);
    $dois = Mesa::where('numero', '2')->sole();
    $this->mesas->abrir($this->caixa, '2');

    expect(fn () => $dois->update(['numero' => '20']))->toThrow(VendaInvalida::class, 'conta aberta')
        ->and(fn () => $dois->delete())->toThrow(VendaInvalida::class, 'conta aberta');

    $dois->refresh()->update(['area' => 'Fundos']);
    expect($dois->refresh()->area)->toBe('Fundos');
});

it('pela tela do PDV: abre a conta e reserva pelo mapa', function () {
    criarSalao($this);
    $this->actingAs($this->colaborador);

    Livewire::test(MesasPdv::class)
        ->assertSee(['Livre: 7', 'Ocupada: 0', 'Reservada: 0', 'Abrir mesa avulsa'])
        ->assertSeeInOrder(['Salão', 'Mesa', '1', 'Livre', 'Varanda', 'Varanda 1'])
        ->callAction('reservar', data: ['nome' => 'Joana', 'hora' => '18:00', 'observacao' => 'aniversário'], arguments: ['mesa' => Mesa::where('numero', '3')->value('id')])
        ->assertNotified('Mesa 3 reservada para Joana às 18:00')
        ->assertSee(['Reservada: 1', 'Joana', 'atrasada 30 min', 'aniversário']);

    $tres = Mesa::where('numero', '3')->sole();

    Livewire::test(MesasPdv::class)
        ->callAction('cancelarReserva', arguments: ['mesa' => $tres->id])
        ->assertNotified('Mesa 3 livre');

    expect($tres->refresh()->reserva_em)->toBeNull();

    Livewire::test(MesasPdv::class)
        ->callAction('abrirConta', arguments: ['mesa' => $tres->id])
        ->assertRedirect(ContaMesaPdv::urlDa(Venda::sole()));

    expect(Venda::sole()->mesa)->toBe('3');

    Livewire::test(MesasPdv::class)
        ->assertSee(['Ocupada: 1', 'R$ 0,00'])
        ->callAction('abrirConta', arguments: ['mesa' => $tres->id])
        ->assertNotified('A mesa 3 já está aberta.');
});

it('sem mesas cadastradas o PDV continua como antes', function () {
    $this->mesas->abrir($this->caixa, '7');

    Livewire::test(MesasPdv::class)
        ->assertSee(['Abrir mesa', '1 mesa aberta'])
        ->assertDontSee(['Abrir mesa avulsa', 'Livre:', 'Fora do mapa']);
});

it('cadastro na Gestão: só o dono, só com o PDV ligado; criar várias e editar', function () {
    $this->get(MesaResource::getUrl('index', panel: 'admin'))->assertOk()->assertSee('Mesas do salão');

    Livewire::test(ManageMesas::class)
        ->callAction('criarVarias', data: ['de' => 1, 'ate' => 4, 'area' => 'Salão', 'lugares' => 2])
        ->assertNotified('4 mesas criadas')
        ->callAction('criarVarias', data: ['de' => 1, 'ate' => 4, 'area' => '', 'lugares' => null])
        ->assertNotified('Todas as mesas da faixa já existiam')
        ->callAction('criarVarias', data: ['de' => 1, 'ate' => 500, 'area' => '', 'lugares' => null])
        ->assertNotified('Informe uma faixa a partir de 1, com o fim maior ou igual ao início e no máximo 100 mesas.');

    expect(Mesa::count())->toBe(4);

    $this->mesas->abrir($this->caixa, '1');

    // um erro de regra segura o modal: cada ação num teste de tela
    Livewire::test(ManageMesas::class)
        ->callTableAction('delete', Mesa::where('numero', '1')->sole())
        ->assertNotified('A mesa 1 está com a conta aberta. Feche a conta antes.');

    Livewire::test(ManageMesas::class)
        ->callTableAction('delete', Mesa::where('numero', '2')->sole())
        ->callTableAction('edit', Mesa::where('numero', '3')->sole(), data: ['numero' => '4'])
        ->assertHasTableActionErrors(['numero']);

    expect(Mesa::pluck('numero')->all())->toBe(['1', '3', '4']);

    $this->actingAs($this->colaborador)->get(MesaResource::getUrl('index', panel: 'admin'))->assertForbidden();

    Configuracao::definir(Configuracao::PDV_ATIVO, '0');
    $this->actingAs($this->dono)->get(MesaResource::getUrl('index', panel: 'admin'))->assertForbidden();
});

it('trocar de mesa leva a conta para uma mesa livre do mapa', function () {
    criarSalao($this);
    $conta = $this->mesas->abrir($this->caixa, '1');
    $this->mesas->abrir($this->caixa, '2');

    Livewire::test(ContaMesaPdv::class, ['conta' => $conta->id])
        ->callAction('transferir', data: ['mesa' => 'Varanda 1'])
        ->assertNotified('A conta agora é da mesa Varanda 1');
});
