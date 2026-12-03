<?php

use App\Filament\Pages\Ajuda;
use App\Filament\Pdv\Pages\CaixaPdv;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Filament\Resources\Insumos\InsumoResource;
use App\Models\Configuracao;
use App\Models\User;
use App\Support\Manual;
use App\Support\Perfil;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->colaborador = User::factory()->create(['perfil' => Perfil::Colaborador]);
});

it('tem um arquivo para cada capítulo e um capítulo para cada arquivo', function () {
    $arquivos = collect(File::files(base_path('docs/manual')))->map(fn ($f) => $f->getFilenameWithoutExtension())->sort()->values()->all();

    expect($arquivos)->toBe(collect(array_keys(Manual::CAPITULOS))->sort()->values()->all());
});

it('o dono lê todos os capítulos', function () {
    $this->actingAs($this->dono);

    $this->get(Ajuda::getUrl())->assertOk()->assertSee('Glossário');

    foreach (Manual::CAPITULOS as $capitulo => $titulo) {
        $this->get(Ajuda::getUrl(['capitulo' => $capitulo]))->assertOk()->assertSee($titulo);
    }
});

it('o colaborador lê só o manual da equipe', function () {
    $this->actingAs($this->colaborador);

    $this->get(Ajuda::getUrl())->assertOk()->assertSee('Manual da equipe')->assertDontSee('Glossário');
    $this->get(Ajuda::getUrl(['capitulo' => 'equipe']))->assertOk()->assertSee('Fechamento do dia');
    $this->get(Ajuda::getUrl(['capitulo' => 'fichas']))->assertNotFound();
    $this->get(Ajuda::getUrl(['capitulo' => 'nao-existe']))->assertNotFound();
});

it('todo "Como usar" aponta para uma seção que existe e que o perfil pode ler', function () {
    foreach (Manual::TELAS as $tela => [$dono, $equipe]) {
        foreach (array_filter([$dono, $equipe]) as $destino) {
            [$capitulo, $secao] = explode('#', $destino);
            expect(Manual::ancoras($capitulo))->toContain($secao);
        }

        if ($equipe !== null) {
            expect($equipe)->toStartWith(Manual::EQUIPE.'#');
        }
    }
});

it('os links entre capítulos apontam para seções que existem', function () {
    foreach (array_keys(Manual::CAPITULOS) as $capitulo) {
        preg_match_all('/\]\((\?capitulo=([a-z-]+))?(#([a-z0-9-]+))?\)/', file_get_contents(Manual::arquivo($capitulo)), $links, PREG_SET_ORDER);

        foreach ($links as $link) {
            $destino = ($link[2] ?? '') !== '' ? $link[2] : $capitulo;
            expect(Manual::CAPITULOS)->toHaveKey($destino);

            if (($link[4] ?? '') !== '') {
                expect(Manual::ancoras($destino))->toContain($link[4]);
            }
        }
    }

    // o manual da equipe não manda o colaborador para capítulos do dono
    expect(file_get_contents(Manual::arquivo(Manual::EQUIPE)))->not->toContain('?capitulo=');
});

it('mostra "Como usar" com o capítulo certo para cada perfil', function () {
    $this->actingAs($this->dono);
    $this->get(InsumoResource::getUrl('index'))->assertSee('Como usar')->assertSee('capitulo=insumos-e-compras#insumos', false);
    $this->get(FechamentoDiarioResource::getUrl('index'))->assertSee('capitulo=dia-a-dia#fechamento-do-dia', false);

    $this->actingAs($this->colaborador);
    $this->get(FechamentoDiarioResource::getUrl('index'))->assertSee('capitulo=equipe#fechamento-do-dia', false);
});

it('mostra "Como usar" nas telas do PDV, apontando para a Ajuda da Gestão', function () {
    Configuracao::definir(Configuracao::PDV_ATIVO, '1');
    $ajuda = Ajuda::getUrl(panel: 'admin');

    $this->actingAs($this->dono);
    $this->get(VenderPdv::getUrl(panel: 'pdv'))->assertSee('Como usar')->assertSee($ajuda.'?capitulo=pdv#vender', false);
    $this->get(CaixaPdv::getUrl(panel: 'pdv'))->assertSee('capitulo=pdv#caixa', false);

    $this->actingAs($this->colaborador);
    $this->get(VenderPdv::getUrl(panel: 'pdv'))->assertSee('capitulo=equipe#vender-no-pdv', false);
    $this->get(CaixaPdv::getUrl(panel: 'pdv'))->assertSee('capitulo=equipe#caixa', false);
});
