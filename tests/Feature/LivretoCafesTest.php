<?php

use App\Filament\Pages\LivretoCafes;
use App\Filament\Resources\CafesEspeciais\Pages\ManageCafesEspeciais;
use App\Filament\Resources\MetodosPreparo\Pages\ManageMetodosPreparo;
use App\Models\CafeEspecial;
use App\Models\MetodoPreparo;
use App\Models\Produto;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->travelTo('2026-12-10 10:00');

    $this->v60 = MetodoPreparo::query()->create([
        'nome' => 'V60', 'subtitulo' => 'Coado, limpo e aromático', 'descricao' => 'Água em espiral sobre o filtro de papel.',
        'historia' => 'Criado pela Hario em 2004.', 'moagem' => 'média-fina', 'temperatura' => '92 °C', 'ordem' => 1,
    ]);
    $this->prensa = MetodoPreparo::query()->create(['nome' => 'Prensa francesa', 'moagem' => 'grossa', 'ordem' => 2]);
    $this->produto = Produto::query()->create(['nome' => 'Experiência V60', 'preco_venda' => '18.00', 'cmv_alvo' => '0.30']);
});

it('cadastra um método pelo formulário', function () {
    Livewire::test(ManageMetodosPreparo::class)
        ->callAction('create', ['nome' => 'B75', 'subtitulo' => 'Fundo plano', 'proporcao' => '15 g para 250 ml', 'ativo' => true])
        ->assertHasNoFormErrors();

    expect(MetodoPreparo::query()->where('nome', 'B75')->first())
        ->proporcao->toBe('15 g para 250 ml')
        ->caracteristicas()->toBe(['Proporção' => '15 g para 250 ml']);
});

it('cadastra o café do mês com os métodos e a ficha de venda', function () {
    Livewire::test(ManageCafesEspeciais::class)
        ->callAction('create', [
            'mes' => '2026-12',
            'nome' => 'Catuaí Amarelo',
            'regiao' => 'Cerrado Mineiro',
            'notas' => 'chocolate, caramelo',
            'pontuacao' => '86.5',
            'experiencias' => [
                ['metodo_preparo_id' => $this->v60->id, 'produto_id' => $this->produto->id],
                ['metodo_preparo_id' => $this->prensa->id, 'produto_id' => null],
            ],
        ])
        ->assertHasNoFormErrors();

    $cafe = CafeEspecial::query()->where('nome', 'Catuaí Amarelo')->firstOrFail();

    expect($cafe->mes)->toBe('2026-12')
        ->and($cafe->pontuacao)->toBe('86.50')
        ->and($cafe->experiencias->pluck('metodo_preparo_id')->all())->toBe([$this->v60->id, $this->prensa->id])
        ->and($cafe->experiencias->first()->produto_id)->toBe($this->produto->id);
});

it('recusa mês em formato errado', function () {
    Livewire::test(ManageCafesEspeciais::class)
        ->callAction('create', ['mes' => '12/2026', 'nome' => 'Café'])
        ->assertHasFormErrors(['mes']);
});

it('método em uso não pode ser excluído', function () {
    CafeEspecial::query()->create(['mes' => '2026-12', 'nome' => 'Bourbon'])
        ->experiencias()->create(['metodo_preparo_id' => $this->v60->id]);

    Livewire::test(ManageMetodosPreparo::class)
        ->assertActionHidden(TestAction::make('delete')->table($this->v60))
        ->assertActionVisible(TestAction::make('delete')->table($this->prensa));

    expect(fn () => $this->v60->delete())->toThrow(LogicException::class);
});

it('o livreto mostra a capa, os cafés do mês com preço e uma página por método ativo', function () {
    $bourbon = CafeEspecial::query()->create(['mes' => '2026-12', 'nome' => 'Bourbon Amarelo', 'notas' => 'mel, laranja', 'pontuacao' => '87', 'produtor' => 'Sítio Boa Vista']);
    $bourbon->experiencias()->create(['metodo_preparo_id' => $this->v60->id, 'produto_id' => $this->produto->id, 'ordem' => 1]);
    $bourbon->experiencias()->create(['metodo_preparo_id' => $this->prensa->id, 'ordem' => 2]);
    CafeEspecial::query()->create(['mes' => '2026-11', 'nome' => 'Café de novembro']);
    MetodoPreparo::query()->create(['nome' => 'Aeropress', 'ativo' => false]);

    Livewire::test(LivretoCafes::class)
        ->assertSet('mes', '2026-12')
        ->assertSeeInOrder(['Métodos &amp; cafés especiais', 'Dezembro/2026', 'Experiências do mês', 'Bourbon Amarelo', 'mel, laranja', 'Sítio Boa Vista', 'V60', 'R$ 18,00', 'Prensa francesa'], false)
        ->assertSee('87,0 pts')
        ->assertDontSee('87,00 pts')
        ->assertSeeInOrder(['Coado, limpo e aromático', 'Como é feito', 'Água em espiral', 'Características', 'média-fina', '92 °C', 'História', 'Hario'])
        ->assertDontSee('Café de novembro')
        ->assertDontSee('Aeropress')
        ->set('mes', '2026-11')
        ->assertSee('Café de novembro')
        ->assertDontSee('Bourbon Amarelo');
});

it('sem café no mês atual, o livreto abre no último mês com café', function () {
    CafeEspecial::query()->create(['mes' => '2026-11', 'nome' => 'Café de novembro']);

    Livewire::test(LivretoCafes::class)
        ->assertSet('mes', '2026-11')
        ->assertSee('Café de novembro');
});

it('ficha de venda excluída só tira o preço do livreto', function () {
    $cafe = CafeEspecial::query()->create(['mes' => '2026-12', 'nome' => 'Bourbon']);
    $experiencia = $cafe->experiencias()->create(['metodo_preparo_id' => $this->v60->id, 'produto_id' => $this->produto->id]);

    $this->produto->delete();

    expect($experiencia->refresh()->produto_id)->toBeNull();
    Livewire::test(LivretoCafes::class)->assertSee('Bourbon')->assertDontSee('R$ 18,00');
});

it('a foto do método aparece no livreto e o arquivo antigo sai ao trocar ou excluir', function () {
    Storage::fake(MetodoPreparo::DISCO_FOTOS);

    Livewire::test(ManageMetodosPreparo::class)
        ->callAction(TestAction::make('edit')->table($this->prensa), ['foto' => UploadedFile::fake()->image('prensa.jpg', 800, 500)])
        ->assertHasNoFormErrors();

    $primeira = $this->prensa->refresh()->foto;
    Storage::disk(MetodoPreparo::DISCO_FOTOS)->assertExists($primeira);
    expect($primeira)->toStartWith('metodos/');

    Livewire::test(LivretoCafes::class)
        ->assertSeeHtml('uploads/'.$primeira)
        ->assertSee('Espaço da foto'); // a V60 continua sem foto

    $this->prensa->update(['foto' => UploadedFile::fake()->image('nova.jpg')->store('metodos', MetodoPreparo::DISCO_FOTOS)]);
    Storage::disk(MetodoPreparo::DISCO_FOTOS)->assertMissing($primeira);

    $segunda = $this->prensa->foto;
    $this->prensa->delete();
    Storage::disk(MetodoPreparo::DISCO_FOTOS)->assertMissing($segunda);
});

it('o colaborador não abre o livreto nem os cadastros', function () {
    $this->actingAs(User::factory()->create(['perfil' => 'colaborador']));

    $this->get(LivretoCafes::getUrl())->assertForbidden();
    $this->get(ManageCafesEspeciais::getUrl())->assertForbidden();
    $this->get(ManageMetodosPreparo::getUrl())->assertForbidden();
});

it('a pontuação guarda 2 casas e o livreto mostra só as que precisa', function () {
    $cafe = CafeEspecial::query()->create(['mes' => '2026-12', 'nome' => 'Moquinha', 'pontuacao' => '84.25']);
    CafeEspecial::query()->create(['mes' => '2026-12', 'nome' => 'Arara', 'pontuacao' => '86.5']);

    expect($cafe->refresh()->pontuacao)->toBe('84.25');

    Livewire::test(LivretoCafes::class)
        ->assertSee('84,25 pts')
        ->assertSee('86,5 pts')
        ->assertDontSee('86,50 pts');
});
