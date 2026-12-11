<?php

use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\PagamentosEquipe;
use App\Filament\Pages\PainelMes;
use App\Models\Colaborador;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\EscalaTurno;
use App\Models\User;
use App\Services\IndicesService;
use App\Support\Perfil;
use Livewire\Livewire;

beforeEach(function () {
    // hoje: quarta 16/12; semanas de referência = 16/11 a 13/12
    $this->travelTo('2026-12-16 10:00');
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));

    ContaFixa::query()->create(['nome' => 'Aluguel', 'categoria' => 'Ocupação', 'valor' => '1000', 'recorrencia' => 'mensal', 'vigencia_inicio' => '2026-01-01']);
    ContaFixa::query()->create(['nome' => 'Pró-labore', 'categoria' => 'Pessoas', 'valor' => '3000', 'recorrencia' => 'mensal', 'vigencia_inicio' => '2026-01-01']);

    $this->carla = Colaborador::query()->create(['nome' => 'Carla Lima']);
    $this->carla->remuneracoes()->create(['forma' => 'mensal', 'valor' => '2000', 'encargos_percentual' => '0.20', 'vigencia_inicio' => '2026-01-01']);

    // Ana: diária 120, 3 dias nas semanas de 30/11 e 07/12 (uma falta fica fora)
    $this->ana = Colaborador::query()->create(['nome' => 'Ana Souza', 'apelido' => 'Ana']);
    $this->ana->remuneracoes()->create(['forma' => 'diaria', 'valor' => '120', 'vigencia_inicio' => '2026-01-01']);
    foreach (['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-07', '2026-12-08', '2026-12-09'] as $dia) {
        EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => $dia, 'inicio' => '08:00', 'fim' => '14:00', 'presenca' => 'trabalhou']);
    }
    EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => '2026-12-10', 'inicio' => '08:00', 'fim' => '14:00', 'presenca' => 'faltou']);
});

it('desligado, os custos fixos não mudam; ligado, cada pessoa entra com encargos (caso 21.7)', function () {
    $antes = app(IndicesService::class)->doMes(2026, 12);
    expect((string) $antes->custosFixos->total)->toBe('4000.00');

    Configuracao::definir(Configuracao::EQUIPE_NAS_METAS, '1');
    $depois = app(IndicesService::class)->doMes(2026, 12);

    $equipe = collect($depois->custosFixos->linhas)->where('origem', 'equipe');
    expect($equipe->map(fn ($l) => [$l->nome, (string) $l->valorMensal])->values()->all())->toBe([
        ['Equipe: Ana', '1594.29'],
        ['Equipe: Carla', '2400.00'],
    ])->and((string) $depois->custosFixos->total)->toBe('7994.29')
        ->and($depois->resultado->pontoEquilibrio->isGreaterThan($antes->resultado->pontoEquilibrio))->toBeTrue();
});

it('avisa conta fixa de Pessoas que contaria duas vezes (o pró-labore não)', function () {
    Configuracao::definir(Configuracao::EQUIPE_NAS_METAS, '1');

    Livewire::test(PainelMes::class)
        ->set('mes', '2026-12')
        ->assertSee('Equipe: Carla')
        ->assertDontSee('estas contas fixas de Pessoas');

    ContaFixa::query()->create(['nome' => 'Ajudante de fim de semana', 'categoria' => 'Pessoas', 'valor' => '800', 'recorrencia' => 'mensal', 'vigencia_inicio' => '2026-01-01']);

    Livewire::test(PainelMes::class)
        ->set('mes', '2026-12')
        ->assertSee('estas contas fixas de Pessoas também: Ajudante de fim de semana');
});

it('liga pela configuração e mostra o previsto ao lado do pagamento', function () {
    Livewire::test(PagamentosEquipe::class)->assertDontSee('Previsto nas metas');

    Livewire::test(ConfiguracaoFinanceira::class)
        ->fillForm([Configuracao::EQUIPE_NAS_METAS => true])
        ->call('salvar')
        ->assertHasNoFormErrors();

    expect(Configuracao::equipeNasMetas())->toBeTrue();

    Livewire::test(PagamentosEquipe::class)
        ->set('mes', '2026-12')
        ->assertSee('Previsto nas metas')
        ->assertSee('R$ 1.594,29')
        ->assertSee('R$ 2.400,00');
});
