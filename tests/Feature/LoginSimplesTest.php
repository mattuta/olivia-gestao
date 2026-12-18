<?php

use App\Filament\Auth\EditarPerfil;
use App\Filament\Auth\Login;
use App\Filament\Resources\Usuarios\Pages\ManageUsuarios;
use App\Livewire\TrocarOperador;
use App\Models\Colaborador;
use App\Models\Configuracao;
use App\Models\RegistroAtividade;
use App\Models\User;
use App\Services\TrocaOperadorService;
use App\Support\Perfil;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->dono = User::factory()->create(['name' => 'Dono', 'email' => 'dono@olivia.test', 'password' => 'senha-forte-1', 'perfil' => Perfil::Dono]);
    $this->ana = User::factory()->create(['name' => 'Ana Souza', 'email' => null, 'usuario' => 'ana', 'password' => 'senha-da-ana', 'pin' => '1234', 'perfil' => Perfil::Colaborador]);
});

it('entra com usuário (sem diferenciar maiúsculas) ou com e-mail (caso 21.3)', function () {
    Livewire::test(Login::class)
        ->fillForm(['email' => ' Ana ', 'password' => 'senha-da-ana'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(auth()->user()->is($this->ana))->toBeTrue();
    auth()->logout();

    Livewire::test(Login::class)
        ->fillForm(['email' => 'dono@olivia.test', 'password' => 'senha-forte-1'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(auth()->user()->is($this->dono))->toBeTrue();
});

it('login errado por usuário fica no registro com o usuário tentado', function () {
    Livewire::test(Login::class)
        ->fillForm(['email' => 'ana', 'password' => 'errada'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    expect(auth()->check())->toBeFalse()
        ->and(RegistroAtividade::firstWhere('acao', 'falha_login')->descricao)->toBe('Tentativa de login falhou para “ana”');
});

it('o dono cria usuário sem e-mail, com PIN; recusa usuário repetido, inválido e sem nenhum dos dois', function () {
    $this->actingAs($this->dono);

    Livewire::test(ManageUsuarios::class)
        ->callAction(CreateAction::class, data: ['name' => 'Bruno', 'usuario' => 'Bruno.L', 'password' => 'senha-do-bruno', 'pin' => '4321', 'perfil' => 'colaborador', 'ativo' => true])
        ->assertHasNoActionErrors()
        ->assertSee('bruno.l');

    $bruno = User::firstWhere('name', 'Bruno');
    expect($bruno->usuario)->toBe('bruno.l')
        ->and($bruno->email)->toBeNull()
        ->and(Hash::check('4321', $bruno->pin))->toBeTrue();

    foreach ([
        ['usuario', ['usuario' => 'ANA']],
        ['usuario', ['usuario' => 'ana souza']],
        ['pin', ['usuario' => 'carla', 'pin' => '12']],
        ['usuario', []],
    ] as [$campo, $dados]) {
        Livewire::test(ManageUsuarios::class)
            ->callAction(CreateAction::class, data: ['name' => 'Carla', 'password' => 'senha-da-carla', 'perfil' => 'colaborador', ...$dados])
            ->assertHasActionErrors([$campo]);
    }
});

it('no perfil, quem entra por usuário não precisa de e-mail, troca o PIN e vê a própria ficha', function () {
    Colaborador::query()->create(['nome' => 'Ana Souza', 'funcao' => 'Barista', 'chave_pix' => 'ana@pix', 'user_id' => $this->ana->id])
        ->remuneracoes()->create(['forma' => 'diaria', 'valor' => '120', 'vigencia_inicio' => '2026-01-01']);
    $this->actingAs($this->ana);
    Filament::setCurrentPanel('admin');

    Livewire::test(EditarPerfil::class)
        ->assertSee('Minha ficha')
        ->assertSee('Barista')
        ->assertSee('R$ 120,00 / diária')
        ->fillForm(['pin' => '9876'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('9876', $this->ana->fresh()->pin))->toBeTrue();
});

it('troca de operador no PDV com PIN; PIN errado fica no registro e bloqueia depois de 5 tentativas (caso 21.3)', function () {
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    $this->actingAs($this->dono);
    $servico = app(TrocaOperadorService::class);

    expect($servico->operadores($this->dono)->pluck('name')->all())->toBe(['Ana Souza']);

    expect(fn () => $servico->trocar($this->ana->id, '0000'))->toThrow(LogicException::class, 'PIN errado.')
        ->and(auth()->user()->is($this->dono))->toBeTrue()
        ->and(RegistroAtividade::firstWhere('acao', 'falha_login')->descricao)->toBe('PIN errado na troca de operador para “Ana Souza”');

    $servico->trocar($this->ana->id, '1234');
    expect(auth()->user()->is($this->ana))->toBeTrue();

    // de volta ao dono: ele não tem PIN, então não aparece como operador
    expect($servico->operadores($this->ana))->toBeEmpty();

    foreach (range(1, 5) as $tentativa) {
        rescue(fn () => $servico->trocar($this->ana->id, '0000'), report: false);
    }
    expect(fn () => $servico->trocar($this->ana->id, '1234'))->toThrow(LogicException::class, 'Muitas tentativas');
});

it('abrir sessões novas não dá mais chances contra o PIN de alguém: 10 erros bloqueiam o operador por 15 minutos', function () {
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    $this->actingAs($this->dono);
    $servico = app(TrocaOperadorService::class);

    foreach (range(1, 10) as $tentativa) {
        if ($tentativa % 5 === 1) {
            session()->invalidate(); // sessão nova: o limite da sessão recomeça
        }
        rescue(fn () => $servico->trocar($this->ana->id, '0000'), report: false);
    }

    session()->invalidate();
    expect(fn () => $servico->trocar($this->ana->id, '1234'))->toThrow(LogicException::class, 'Muitas tentativas');

    $this->travel(16)->minutes();
    $servico->trocar($this->ana->id, '1234');
    expect(auth()->user()->is($this->ana))->toBeTrue();
});

it('o botão de trocar operador aparece só com o PDV ligado e alguém com PIN', function () {
    $this->actingAs($this->dono);

    Livewire::test(TrocarOperador::class)->assertActionHidden('trocar');

    Configuracao::definir(Configuracao::PDV_ATIVO, '1');

    Livewire::test(TrocarOperador::class)
        ->assertActionVisible('trocar')
        ->callAction('trocar', data: ['operador' => $this->ana->id, 'pin' => '1234'])
        ->assertRedirect();

    expect(auth()->user()->is($this->ana))->toBeTrue();
});
