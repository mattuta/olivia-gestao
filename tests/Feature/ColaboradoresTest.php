<?php

use App\Domain\Equipe\FormaRemuneracao;
use App\Filament\Resources\Colaboradores\ColaboradorResource;
use App\Filament\Resources\Colaboradores\Pages\ManageColaboradores;
use App\Models\Colaborador;
use App\Models\RegistroAtividade;
use App\Models\User;
use App\Support\Perfil;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-11 10:00');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->actingAs($this->dono);
    $this->undoRepeater = Repeater::fake();
});

afterEach(fn () => ($this->undoRepeater)());

it('cadastra o colaborador com remuneração e mostra o valor de hoje', function () {
    $login = User::factory()->create(['name' => 'Ana Souza', 'perfil' => Perfil::Colaborador]);

    Livewire::test(ManageColaboradores::class)
        ->callAction(CreateAction::class, data: [
            'nome' => 'Ana Paula Souza',
            'apelido' => 'Ana',
            'funcao' => 'Barista',
            'cpf' => '529.982.247-25',
            'admissao' => '2026-11-01',
            'user_id' => $login->id,
            'remuneracoes' => [
                ['forma' => 'diaria', 'valor' => '120', 'encargos_percentual' => '0', 'vigencia_inicio' => '2026-11-01', 'vigencia_fim' => null],
            ],
        ])
        ->assertHasNoActionErrors()
        ->assertSee('Ana Paula Souza')
        ->assertSee('R$ 120,00 / diária')
        ->assertSee('Ana Souza');

    $ana = Colaborador::sole();
    expect($ana->cpf)->toBe('52998224725')
        ->and($ana->usuario->is($login))->toBeTrue()
        ->and($ana->remuneracaoEm(today())->forma)->toBe(FormaRemuneracao::Diaria)
        ->and(RegistroAtividade::query()->where('modelo', 'Colaborador')->where('acao', 'criou')->exists())->toBeTrue();
});

it('recusa CPF inválido ou repetido, login de outra ficha e períodos que se cruzam (casos 21.1 e 21.2)', function () {
    $login = User::factory()->create(['perfil' => Perfil::Colaborador]);
    Colaborador::query()->create(['nome' => 'Bruno', 'cpf' => '52998224725', 'user_id' => $login->id]);

    foreach ([
        ['cpf', ['cpf' => '529.982.247-24']],
        // mesmo CPF do Bruno
        ['cpf', ['cpf' => '529.982.247-25']],
        ['user_id', ['user_id' => $login->id]],
        // o primeiro período termina no dia em que o segundo começa
        ['remuneracoes', ['remuneracoes' => [
            ['forma' => 'diaria', 'valor' => '100', 'encargos_percentual' => '0', 'vigencia_inicio' => '2026-11-01', 'vigencia_fim' => '2026-12-01'],
            ['forma' => 'mensal', 'valor' => '2000', 'encargos_percentual' => '20', 'vigencia_inicio' => '2026-12-01', 'vigencia_fim' => null],
        ]]],
    ] as [$campo, $dados]) {
        Livewire::test(ManageColaboradores::class)
            ->callAction(CreateAction::class, data: ['nome' => 'Carla', ...$dados])
            ->assertHasActionErrors([$campo]);
    }

    expect(Colaborador::query()->count())->toBe(1);
});

it('dá novo valor: a remuneração atual termina na véspera (caso 21.1)', function () {
    $ana = Colaborador::query()->create(['nome' => 'Ana']);
    $ana->remuneracoes()->create(['forma' => 'diaria', 'valor' => '100', 'vigencia_inicio' => '2026-11-01']);

    Livewire::test(ManageColaboradores::class)
        ->callTableAction('novoValor', $ana, data: ['forma' => 'mensal', 'valor' => '2000', 'encargos_percentual' => '20', 'vigencia_inicio' => '2026-12-01'])
        ->assertHasNoTableActionErrors()
        ->assertSee('R$ 2.000,00 / mês')
        ->assertSee('+ 20,0% de encargos');

    $linhas = $ana->remuneracoes()->get();
    expect($linhas)->toHaveCount(2)
        ->and($linhas[0]->vigencia_fim->format('Y-m-d'))->toBe('2026-11-30')
        ->and((string) $linhas[1]->encargos_percentual)->toBe('0.2000')
        ->and($ana->fresh()->remuneracaoEm(new DateTimeImmutable('2026-11-30'))->valor)->toBe('100.00');

    // data igual ou antes do último início → recusada, nada muda
    Livewire::test(ManageColaboradores::class)
        ->callTableAction('novoValor', $ana, data: ['forma' => 'mensal', 'valor' => '2100', 'encargos_percentual' => '20', 'vigencia_inicio' => '2026-12-01']);

    expect($ana->remuneracoes()->count())->toBe(2);
});

it('edita a ficha mantendo o CPF formatado e a lista mostra só os ativos', function () {
    $ana = Colaborador::query()->create(['nome' => 'Ana', 'cpf' => '52998224725']);
    $bruno = Colaborador::query()->create(['nome' => 'Bruno', 'ativo' => false]);

    Livewire::test(ManageColaboradores::class)
        ->assertCanSeeTableRecords([$ana])
        ->assertCanNotSeeTableRecords([$bruno])
        ->mountTableAction(EditAction::class, $ana)
        ->assertTableActionDataSet(['cpf' => '529.982.247-25'])
        ->setTableActionData(['funcao' => 'Caixa'])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    expect($ana->fresh()->funcao)->toBe('Caixa')
        ->and($ana->fresh()->cpf)->toBe('52998224725');
});

it('só o dono vê a equipe', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]))
        ->get(ColaboradorResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs($this->dono)
        ->get(ColaboradorResource::getUrl('index'))
        ->assertOk();
});
