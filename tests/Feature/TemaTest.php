<?php

use App\Filament\Pages\Aparencia;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\User;
use App\Support\Perfil;
use Livewire\Livewire;

beforeEach(function () {
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->actingAs($this->dono);
});

it('o padrão é o tema de sempre, sem a folha Bauhaus', function () {
    expect(Configuracao::tema())->toBe(Configuracao::TEMA_NEO_BRUTALISTA);

    $this->get('/admin')->assertOk()
        ->assertSee('css/olivia/tema.css', false)
        ->assertDontSee('css/olivia/bauhaus.css', false)
        ->assertDontSee('css/olivia/clean.css', false)
        ->assertDontSee('olvFonte', false);

    $this->get('/admin/login')->assertDontSee('bauhaus.css', false);
});

it('o dono troca para Bauhaus e a folha vale na Gestão, no PDV e no login', function () {
    Livewire::test(Aparencia::class)
        ->assertSet('data.tema', Configuracao::TEMA_NEO_BRUTALISTA)
        ->set('data.tema', Configuracao::TEMA_BAUHAUS)
        ->call('salvar')
        ->assertNotified('Tema salvo: Bauhaus');

    expect(Configuracao::tema())->toBe(Configuracao::TEMA_BAUHAUS);

    // a folha vem depois da de sempre; os gráficos ganham a fonte do tema
    $this->get('/admin')->assertSeeInOrder(['css/olivia/tema.css', 'css/olivia/bauhaus.css'], false)->assertSee('olvFonte', false);

    $dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $dinheiro->id);
    $this->get(VenderPdv::getUrl(panel: 'pdv'))->assertOk()->assertSee('css/olivia/bauhaus.css', false);

    auth()->logout();
    $this->get('/admin/login')->assertSee('css/olivia/bauhaus.css', false);
});

it('o tema Clean vem por cima do de sempre, sem a folha Bauhaus', function () {
    Livewire::test(Aparencia::class)
        ->set('data.tema', Configuracao::TEMA_CLEAN)
        ->call('salvar')
        ->assertNotified('Tema salvo: Clean');

    $this->get('/admin')->assertOk()
        ->assertSeeInOrder(['css/olivia/tema.css', 'css/olivia/clean.css'], false)
        ->assertDontSee('css/olivia/bauhaus.css', false)
        ->assertSee('olvFonte', false);

    auth()->logout();
    $this->get('/admin/login')->assertSee('css/olivia/clean.css', false);
});

it('volta ao tema de sempre e ignora valor desconhecido', function () {
    Configuracao::definir(Configuracao::TEMA, Configuracao::TEMA_BAUHAUS);

    Livewire::test(Aparencia::class)
        ->set('data.tema', Configuracao::TEMA_NEO_BRUTALISTA)
        ->call('salvar');

    $this->get('/admin')->assertDontSee('bauhaus.css', false);

    Configuracao::definir(Configuracao::TEMA, 'qualquer');
    expect(Configuracao::tema())->toBe(Configuracao::TEMA_NEO_BRUTALISTA);

    Livewire::test(Aparencia::class)
        ->set('data.tema', 'qualquer')
        ->call('salvar')
        ->assertHasFormErrors(['tema']);
});

it('a aparência é só do dono', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]))
        ->get(Aparencia::getUrl(panel: 'admin'))->assertForbidden();
});
