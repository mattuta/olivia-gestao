<?php

use App\Filament\Pages\Backups;
use App\Filament\Resources\Usuarios\Pages\ManageUsuarios;
use App\Filament\Widgets\PrimeirosPassosWidget;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\Equipamento;
use App\Models\MeioPagamento;
use App\Models\User;
use App\Services\BackupService;
use App\Services\ContasPagarService;
use App\Services\DadosExemploService;
use App\Services\PrimeirosPassosService;
use Database\Seeders\CenarioExemploSeeder;
use Database\Seeders\FinanceiroSeeder;
use Filament\Actions\CreateAction;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->pastaBackups = sys_get_temp_dir().DIRECTORY_SEPARATOR.'olivia-backups-'.uniqid();
    config(['olivia.backups' => $this->pastaBackups]);
    $this->usuario = User::factory()->create();
    $this->actingAs($this->usuario);
});

afterEach(function () {
    File::deleteDirectory($this->pastaBackups);
});

it('semeia só o aluguel real a partir da abertura prevista', function () {
    $this->seed(FinanceiroSeeder::class);

    expect(ContaFixa::query()->orderBy('vigencia_inicio')->get()->map(fn ($c) => [(string) $c->valor, $c->vigencia_inicio->toDateString(), $c->vigencia_fim?->toDateString()])->all())
        ->toBe([['1000.00', '2026-12-01', '2027-05-31'], ['1200.00', '2027-06-01', null]])
        ->and(MeioPagamento::count())->toBe(0)
        ->and(Configuracao::valor(Configuracao::DATA_ABERTURA))->toBeNull();
});

it('remove só o exemplo que não foi usado e cria o aluguel real', function () {
    $this->seed(CenarioExemploSeeder::class);
    Configuracao::definir(Configuracao::LUCRO_DESEJADO_MENSAL, '3000'); // editado: fica
    $internet = ContaFixa::firstWhere('nome', 'Internet');
    app(ContasPagarService::class)->pagar($internet, '2026-11', '2026-11-05', '100.00'); // usada: fica

    $servico = app(DadosExemploService::class);
    $encontrados = $servico->encontrar();

    expect(count($encontrados['contas']))->toBe(6)
        ->and(count($encontrados['meios']))->toBe(3)
        ->and($encontrados['configuracoes'])->toBe([Configuracao::DATA_ABERTURA, Configuracao::PESOS_DIA, Configuracao::TICKET_MEDIO_ESTIMADO, Configuracao::INVESTIMENTO_INICIAL]);

    $this->artisan('olivia:limpar-exemplo', ['--force' => true])->assertSuccessful();

    expect(ContaFixa::query()->pluck('nome')->sort()->values()->all())->toBe(['Aluguel', 'Aluguel', 'Internet'])
        ->and(ContaFixa::firstWhere('valor', '1000.00')->vigencia_inicio->toDateString())->toBe('2026-12-01')
        ->and(Equipamento::count())->toBe(0)
        ->and(MeioPagamento::count())->toBe(0)
        ->and(Configuracao::valor(Configuracao::DATA_ABERTURA))->toBeNull()
        ->and(Configuracao::valor(Configuracao::LUCRO_DESEJADO_MENSAL))->toBe('3000')
        ->and($servico->existe())->toBeFalse()
        ->and(app(BackupService::class)->listar())->toHaveCount(1);

    $this->artisan('olivia:limpar-exemplo')->expectsOutput('Nenhum dado de exemplo encontrado.')->assertSuccessful();
});

it('mantém conta de exemplo já editada e as duas faixas do aluguel juntas', function () {
    $this->seed(CenarioExemploSeeder::class);
    ContaFixa::firstWhere('valor', '1000.00')->update(['dia_vencimento' => 25]);
    ContaFixa::firstWhere('nome', 'Água')->update(['dia_vencimento' => 10]);

    $nomes = collect(app(DadosExemploService::class)->encontrar()['contas'])->pluck('nome')->sort()->values()->all();

    expect($nomes)->toBe(['DAS do MEI', 'Energia (parte fixa)', 'Internet', 'Pró-labore']);

    app(DadosExemploService::class)->remover();

    expect(ContaFixa::query()->where('nome', 'Aluguel')->pluck('vigencia_inicio')->map->toDateString()->sort()->values()->all())
        ->toBe(['2026-11-01', '2027-05-01']);
});

it('faz backup consistente, mantém os últimos 30 e não aceita nome de fora', function () {
    $servico = app(BackupService::class);
    File::ensureDirectoryExists($this->pastaBackups);

    foreach (range(1, 30) as $dia) {
        File::put($this->pastaBackups.'/olivia-2026-10-'.str_pad((string) $dia, 2, '0', STR_PAD_LEFT).'-120000.sqlite', 'x');
    }

    $this->travelTo('2026-11-13 12:00:00');
    $this->artisan('olivia:backup')->assertSuccessful();

    $backups = $servico->listar();

    expect($backups)->toHaveCount(30)
        ->and($backups[0]['nome'])->toBe('olivia-2026-11-13-120000.sqlite')
        ->and($backups[0]['data']->format('d/m/Y H:i'))->toBe('13/11/2026 12:00')
        ->and(File::exists($this->pastaBackups.'/olivia-2026-10-01-120000.sqlite'))->toBeFalse()
        ->and(fn () => $servico->caminho('../.env'))->toThrow(InvalidArgumentException::class);

    // O arquivo é um banco SQLite de verdade, com as tabelas
    $copia = new PDO('sqlite:'.$servico->caminho($backups[0]['nome']));
    expect((int) $copia->query('select count(*) from users')->fetchColumn())->toBe(1);
});

it('faz e baixa backup pela tela', function () {
    Livewire::test(Backups::class)
        ->assertSee('Nenhum backup ainda')
        ->callAction('fazer')
        ->assertNotified('Backup feito');

    $nome = app(BackupService::class)->listar()[0]['nome'];

    Livewire::test(Backups::class)
        ->assertSee($nome)
        ->call('baixar', $nome)
        ->assertFileDownloaded($nome);
});

it('cadastra usuário, mantém a senha ao editar e não deixa excluir a si mesmo', function () {
    Livewire::test(ManageUsuarios::class)
        ->callAction(CreateAction::class, data: ['name' => 'Ana', 'email' => 'ana@olivia.test', 'password' => 'senha-forte-1'])
        ->assertHasNoActionErrors();

    $ana = User::firstWhere('email', 'ana@olivia.test');

    Livewire::test(ManageUsuarios::class)
        ->callTableAction('edit', $ana, data: ['name' => 'Ana Paula', 'password' => ''])
        ->assertHasNoTableActionErrors()
        ->assertTableActionHidden('delete', $this->usuario)
        ->assertTableActionVisible('delete', $ana);

    expect($ana->fresh()->name)->toBe('Ana Paula')
        ->and(Hash::check('senha-forte-1', $ana->fresh()->password))->toBeTrue();
});

it('mostra os primeiros passos e remove o exemplo pelo Início', function () {
    $this->seed(CenarioExemploSeeder::class);

    expect(app(PrimeirosPassosService::class)->concluido())->toBeFalse()
        ->and(PrimeirosPassosWidget::canView())->toBeTrue();

    Livewire::test(PrimeirosPassosWidget::class)
        ->assertSee('Remover os dados de exemplo')
        ->assertSee('Inventário inicial fechado')
        ->callAction('removerExemplo')
        ->assertNotified('Dados de exemplo removidos');

    $itens = collect(app(PrimeirosPassosService::class)->itens())->keyBy('chave');

    expect($itens['exemplo']['feito'])->toBeTrue()
        ->and($itens['backup']['feito'])->toBeTrue()
        ->and($itens['abertura']['feito'])->toBeFalse()
        ->and($itens['contas']['feito'])->toBeFalse(); // aluguel real ainda sem dia de vencimento
});
