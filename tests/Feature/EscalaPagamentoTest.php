<?php

use App\Domain\Equipe\Presenca;
use App\Filament\Pages\Escala;
use App\Filament\Pages\PagamentosEquipe;
use App\Models\Colaborador;
use App\Models\ColaboradorLancamento;
use App\Models\ColaboradorPagamento;
use App\Models\EscalaTurno;
use App\Models\User;
use App\Services\EquipeService;
use App\Support\Perfil;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-16 10:00');
    $this->dono = User::factory()->create(['perfil' => Perfil::Dono]);
    $this->actingAs($this->dono);

    $this->ana = Colaborador::query()->create(['nome' => 'Ana Souza', 'apelido' => 'Ana', 'funcao' => 'Barista']);
    $this->ana->remuneracoes()->create(['forma' => 'diaria', 'valor' => '120', 'vigencia_inicio' => '2026-11-01']);
    $this->carla = Colaborador::query()->create(['nome' => 'Carla Lima', 'admissao' => '2026-12-10']);
    $this->carla->remuneracoes()->create(['forma' => 'mensal', 'valor' => '2000', 'vigencia_inicio' => '2026-12-10']);
});

it('monta a escala: turno em vários dias, ponto, conferir o dia e copiar a semana (caso 21.4)', function () {
    Livewire::test(Escala::class)
        ->assertSee('seg 14/12')
        ->callAction('novoTurno', data: ['colaborador_id' => $this->ana->id, 'dias' => ['2026-12-14', '2026-12-15', '2026-12-16'], 'inicio' => '09:00', 'fim' => '17:30', 'intervalo_minutos' => 30])
        ->assertHasNoActionErrors()
        ->assertSee('09:00–17:30');

    expect(EscalaTurno::query()->count())->toBe(3)
        ->and((string) EscalaTurno::first()->horas)->toBe('8.00');

    // custo previsto: 3 diárias; a Carla é mensal
    Livewire::test(Escala::class)->assertSee('R$ 360,00')->assertSee('mensal');

    $turno = EscalaTurno::query()->whereDate('data', '2026-12-15')->sole();
    Livewire::test(Escala::class)
        ->callAction('editarTurno', data: ['inicio' => '09:00', 'fim' => '17:30', 'intervalo_minutos' => 30, 'presenca' => 'faltou', 'horas_reais' => null], arguments: ['turno' => $turno->id])
        ->assertHasNoActionErrors()
        ->callAction('conferirDia', data: ['dia' => '2026-12-14']);

    expect($turno->fresh()->presenca)->toBe(Presenca::Faltou)
        ->and(EscalaTurno::query()->whereDate('data', '2026-12-14')->sole()->presenca)->toBe(Presenca::Trabalhou)
        ->and(EscalaTurno::query()->whereDate('data', '2026-12-16')->sole()->presenca)->toBeNull();

    // semana seguinte: copia os 3, sem o ponto; copiar de novo não repete
    Livewire::test(Escala::class)
        ->call('mudarSemana', 1)
        ->callAction('copiarSemana')
        ->callAction('copiarSemana');

    expect(EscalaTurno::query()->where('data', '>=', '2026-12-21')->count())->toBe(3)
        ->and(EscalaTurno::query()->where('data', '>=', '2026-12-21')->whereNotNull('presenca')->count())->toBe(0);
});

it('recusa intervalo maior que o turno', function () {
    Livewire::test(Escala::class)
        ->callAction('novoTurno', data: ['colaborador_id' => $this->ana->id, 'dias' => ['2026-12-14'], 'inicio' => '08:00', 'fim' => '09:00', 'intervalo_minutos' => 60])
        ->assertHasActionErrors(['intervalo_minutos']);

    expect(EscalaTurno::query()->count())->toBe(0);
});

it('calcula, lança, fecha (com trava), imprime o recibo e reabre o pagamento do mês (casos 21.5 e 21.6)', function () {
    foreach (['2026-12-01', '2026-12-02', '2026-12-04'] as $dia) {
        EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => $dia, 'inicio' => '08:00', 'fim' => '14:00', 'presenca' => 'trabalhou']);
    }
    EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => '2026-12-03', 'inicio' => '08:00', 'fim' => '14:00', 'presenca' => 'faltou']);
    $aConferir = EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => '2026-12-05', 'inicio' => '08:00', 'fim' => '14:00']);

    Livewire::test(PagamentosEquipe::class)
        ->set('mes', '2026-12')
        ->assertSee('R$ 360,00')
        ->assertSee('1 turno(s) da escala a conferir.')
        // Carla: mensal com admissão em 10/12
        ->assertSee('R$ 1.419,35')
        ->assertSee('22 de 31 dias (10/12 a 31/12)')
        ->callAction('lancar', data: ['tipo' => 'extra', 'descricao' => 'Domingo extra', 'valor' => '30', 'data' => '2026-12-06'], arguments: ['colaborador' => $this->ana->id])
        ->callAction('lancar', data: ['tipo' => 'desconto', 'descricao' => 'Adiantamento', 'valor' => '100', 'data' => '2026-12-10'], arguments: ['colaborador' => $this->ana->id])
        ->assertSee('R$ 290,00')
        // com turno a conferir não fecha
        ->callAction('fechar', data: ['data_pagamento' => '2026-12-31', 'meio' => 'Pix'], arguments: ['colaborador' => $this->ana->id]);

    expect(ColaboradorPagamento::query()->count())->toBe(0);

    $aConferir->update(['presenca' => 'faltou']);

    Livewire::test(PagamentosEquipe::class)
        ->set('mes', '2026-12')
        ->callAction('fechar', data: ['data_pagamento' => '2026-12-31', 'meio' => 'Pix'], arguments: ['colaborador' => $this->ana->id])
        ->assertSee('Pago em 31/12');

    $pagamento = ColaboradorPagamento::sole();
    expect((string) $pagamento->total)->toBe('290.00')
        ->and($pagamento->detalhes['linhas'][0]['descricao'])->toBe('3 diária(s)')
        ->and($pagamento->detalhes['lancamentos'])->toHaveCount(2);

    // mês travado: turno e lançamento não mudam
    expect(fn () => $aConferir->update(['presenca' => 'trabalhou']))->toThrow(LogicException::class, 'O pagamento de 12/2026 já foi fechado')
        ->and(fn () => ColaboradorLancamento::first()->delete())->toThrow(LogicException::class)
        ->and(fn () => EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => '2026-12-20', 'inicio' => '08:00', 'fim' => '12:00']))->toThrow(LogicException::class);

    // outra pessoa no mesmo mês continua livre
    EscalaTurno::query()->create(['colaborador_id' => $this->carla->id, 'data' => '2026-12-20', 'inicio' => '08:00', 'fim' => '12:00']);

    $this->get(route('equipe.recibo', $pagamento))
        ->assertOk()
        ->assertSee('RECIBO DE PAGAMENTO')
        ->assertSee('Ana Souza')
        ->assertSee('3 diária(s) × R$ 120,00')
        ->assertSee('Adiantamento')
        ->assertSee('R$ 290,00');

    Livewire::test(PagamentosEquipe::class)
        ->set('mes', '2026-12')
        ->callAction('reabrir', arguments: ['pagamento' => $pagamento->id]);

    expect(ColaboradorPagamento::query()->count())->toBe(0);
    $aConferir->update(['presenca' => 'trabalhou']);
    expect((string) app(EquipeService::class)->calcular($this->ana, '2026-12')->total)->toBe('410.00');
});

it('o colaborador vê a escala sem custos e não vê pagamentos nem recibos', function () {
    EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => '2026-12-16', 'inicio' => '08:00', 'fim' => '14:00']);
    $pagamento = ColaboradorPagamento::query()->create(['colaborador_id' => $this->carla->id, 'competencia' => '2026-11', 'data_pagamento' => '2026-11-30', 'base' => '0', 'extras' => '0', 'descontos' => '0', 'total' => '0', 'detalhes' => []]);

    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    Livewire::test(Escala::class)
        ->assertSee('08:00–14:00')
        ->assertDontSee('Custo previsto')
        ->assertActionHidden('novoTurno')
        ->assertActionHidden('copiarSemana');

    $this->get(PagamentosEquipe::getUrl())->assertForbidden();
    $this->get(route('equipe.recibo', $pagamento))->assertForbidden();
});

it('colaborador com escala não pode ser excluído', function () {
    EscalaTurno::query()->create(['colaborador_id' => $this->ana->id, 'data' => CarbonImmutable::today(), 'inicio' => '08:00', 'fim' => '14:00']);

    expect($this->ana->temHistorico())->toBeTrue()
        ->and($this->carla->temHistorico())->toBeFalse();
});
