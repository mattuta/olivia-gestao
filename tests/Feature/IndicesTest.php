<?php

use App\Domain\Indices\Cenario;
use App\Models\CalendarioExcecao;
use App\Models\Configuracao;
use App\Models\ContaFixa;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Services\IndicesService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Database\Seeders\CenarioExemploSeeder;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;

beforeEach(function () {
    // Cenário da seção 5 dos casos de teste, com abertura em 01/11/2026
    $this->seed(CenarioExemploSeeder::class);
});

function arred(?BigDecimal $valor, int $casas = 2): string
{
    return (string) $valor->toScale($casas, RoundingMode::HalfUp);
}

it('calcula os índices do mês 1 com os dados do banco (casos 5.1 a 5.5)', function () {
    $mes = app(IndicesService::class)->doMes(2026, 11);

    expect($mes->numeroMes)->toBe(1)
        ->and(arred($mes->custosFixos->total))->toBe('3610.00')
        ->and(arred(BigDecimal::of($mes->parametros->taxaMedia), 4))->toBe('0.0115')
        ->and(arred($mes->resultado->mc, 4))->toBe('0.6585')
        ->and(arred($mes->resultado->pontoEquilibrio))->toBe('5482.16')
        ->and(arred($mes->resultado->metaMes))->toBe('7760.06')
        ->and($mes->origemCmv)->toBe('CMV informado na configuração')
        // novembro/2026 ter–dom = 25 dias
        ->and($mes->parametros->diasAbertos)->toBe(25)
        ->and($mes->somaParticipacoes->isEqualTo(1))->toBeTrue();
});

it('distribui a meta pelos pesos e a soma das metas diárias fecha a meta do mês', function () {
    $mes = app(IndicesService::class)->doMes(2026, 11);

    $soma = BigDecimal::sum(...array_column($mes->metasPorDia, 'meta'));
    $sabado = collect($mes->metasPorDia)->first(fn ($dia) => $dia['data']->format('w') === '6');
    $terca = collect($mes->metasPorDia)->first(fn ($dia) => $dia['data']->format('w') === '2');

    expect(arred($soma))->toBe(arred($mes->resultado->metaMes))
        ->and($sabado['meta']->isEqualTo($terca['meta']->multipliedBy(2)))->toBeTrue();
});

it('pega o aluguel de R$ 1.200 no mês 7 pela vigência (caso 5.9)', function () {
    $mes = app(IndicesService::class)->doMes(2027, 5);

    expect($mes->numeroMes)->toBe(7)
        ->and(arred($mes->custosFixos->total))->toBe('3810.00')
        ->and(arred($mes->resultado->pontoEquilibrio))->toBe('5785.88');
});

it('projeta 12 meses a partir da abertura', function () {
    $projecao = app(IndicesService::class)->projecao();

    expect($projecao)->toHaveCount(12)
        ->and($projecao[0]->numeroMes)->toBe(1)
        ->and(arred($projecao[5]->custosFixos->total))->toBe('3610.00')
        ->and(arred($projecao[6]->custosFixos->total))->toBe('3810.00')
        ->and($projecao[11]->numeroMes)->toBe(12);
});

it('desconta feriados e soma dias extras do calendário', function () {
    CalendarioExcecao::query()->create(['data' => '2026-11-15', 'aberto' => false, 'motivo' => 'Proclamação da República']);
    CalendarioExcecao::query()->create(['data' => '2026-11-29', 'aberto' => false, 'motivo' => 'Folga']);
    CalendarioExcecao::query()->create(['data' => '2026-11-30', 'aberto' => true, 'motivo' => 'Evento (segunda)']);

    expect(app(IndicesService::class)->doMes(2026, 11)->parametros->diasAbertos)->toBe(24);
});

it('deixa conta eventual e conta inativa fora dos custos fixos (caso 5.15)', function () {
    ContaFixa::query()->create(['nome' => 'Conserto', 'valor' => '450', 'recorrencia' => 'eventual', 'vigencia_inicio' => '2026-11-10', 'vigencia_fim' => '2026-11-10']);
    ContaFixa::query()->create(['nome' => 'Alvará', 'valor' => '600', 'recorrencia' => 'anual', 'vigencia_inicio' => '2026-11-01']);
    ContaFixa::query()->create(['nome' => 'Inativa', 'valor' => '999', 'recorrencia' => 'mensal', 'vigencia_inicio' => '2026-11-01', 'ativo' => false]);

    $mes = app(IndicesService::class)->doMes(2026, 11);

    expect(arred($mes->custosFixos->total))->toBe('3660.00')
        ->and(arred($mes->custosFixos->eventuais))->toBe('450.00');
});

it('usa o CMV geral do período escolhido e traduz a meta em produtos', function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
    $periodo = PeriodoVenda::query()->create(['nome' => 'Novembro/2026', 'data_inicio' => '2026-11-01', 'data_fim' => '2026-11-30']);
    $periodo->vendas()->create(['produto_id' => $cafe->id, 'quantidade' => '100']);
    Configuracao::definir(Configuracao::CMV_PERIODO_VENDA_ID, (string) $periodo->id);

    $servico = app(IndicesService::class);
    $mes = $servico->doMes(2026, 11);

    expect(arred(BigDecimal::of($mes->parametros->cmv), 4))->toBe('0.2387')
        ->and($mes->origemCmv)->toBe('CMV geral do período "Novembro/2026"')
        // R$ 325 ≈ 100 cafés a R$ 3,25
        ->and($servico->traduzirMeta('325'))->toBe(['Café coado 100 ml' => 100]);
});

it('aplica cenário e dias de funcionamento sem gravar', function () {
    $servico = app(IndicesService::class);

    $segSab = $servico->doMes(2026, 11, new Cenario(ajusteFixos: '200'), diasFuncionamento: [1, 2, 3, 4, 5, 6]);

    expect(arred($segSab->custosFixos->total))->toBe('3610.00')
        ->and(arred($segSab->resultado->custosFixos))->toBe('3810.00')
        ->and($segSab->parametros->diasAbertos)->toBe(25)
        ->and(ContaFixa::query()->sum('valor'))->toEqual(4710);
});
