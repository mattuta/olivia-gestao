<?php

use App\Models\Configuracao;
use App\Models\FechamentoDiario;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Services\AcompanhamentoService;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Database\Seeders\CenarioExemploSeeder;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class, CenarioExemploSeeder::class]);
    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
    $this->servico = app(AcompanhamentoService::class);
});

function fechar(string $data, string $faturamento, array $extra = []): FechamentoDiario
{
    return FechamentoDiario::query()->create(['data' => $data, 'faturamento_total' => $faturamento, ...$extra]);
}

it('soma o realizado do mês e projeta o fechamento', function () {
    // novembro/2026: ter–dom (25 dias). 03, 04 e 05/11 lançados; hoje = 05/11
    fechar('2026-11-03', '300.00', ['num_vendas' => 20]);
    fechar('2026-11-04', '250.00', ['num_vendas' => 15]);
    fechar('2026-11-05', '350.00', ['num_vendas' => 25, 'horas_abertas' => '9']);

    $mes = $this->servico->doMes(2026, 11, CarbonImmutable::parse('2026-11-05'));
    $a = $mes['acompanhamento'];

    // 01/11 (domingo) passou sem lançamento: conta como zero
    expect((string) $a->realizado)->toBe('900.00')
        ->and($a->diasConsiderados)->toBe(4)
        ->and($a->diasSemFechamento)->toBe(['2026-11-01'])
        ->and((string) $a->projecao->toScale(2, RoundingMode::HalfUp))->toBe('5625.00')
        ->and((string) $a->ticketMedio->toScale(2, RoundingMode::HalfUp))->toBe('15.00')
        ->and((string) $a->faturamentoPorHora->toScale(2, RoundingMode::HalfUp))->toBe('38.89')
        ->and((string) $a->metaMes->toScale(2, RoundingMode::HalfUp))->toBe('7760.06');
});

it('mostra o dia de hoje: meta, quanto falta e clientes pelo ticket', function () {
    $hoje = CarbonImmutable::parse('2026-11-07'); // sábado, peso 2
    $antes = $this->servico->hoje($hoje);

    fechar('2026-11-07', '200.00');
    $depois = $this->servico->hoje($hoje);

    expect($antes['aberto'])->toBeTrue()
        ->and($antes['realizado'])->toBeNull()
        ->and((string) $antes['meta']->toScale(2, RoundingMode::HalfUp))->toBe((string) $antes['falta']->toScale(2, RoundingMode::HalfUp))
        ->and($antes['ticketReal'])->toBeFalse()
        ->and((string) $antes['ticket'])->toBe('18')
        ->and($depois['fechamento'])->not->toBeNull()
        ->and((string) $depois['falta']->toScale(2, RoundingMode::HalfUp))->toBe((string) $antes['meta']->minus(200)->toScale(2, RoundingMode::HalfUp))
        ->and($this->servico->hoje(CarbonImmutable::parse('2026-11-09'))['aberto'])->toBeFalse();
});

it('calcula a perda real com o custo do produto no dia da sobra', function () {
    $fechamento = fechar('2026-11-03', '325.00');
    $fechamento->sobras()->create(['produto_id' => $this->cafe->id, 'produzido' => '20', 'sobra' => '5', 'destino' => 'descarte']);

    $this->cafe->update(['preco_venda' => '4.00']);
    $mes = $this->servico->doMes(2026, 11, CarbonImmutable::parse('2026-11-03'));

    // 5 × 0,775850 = 3,879250 ÷ 325
    expect($fechamento->sobras()->first()->custo_unitario)->toBe('0.775850')
        ->and((string) $mes['perda']->custoDescartado)->toBe('3.879250')
        ->and((string) $mes['perda']->percentual->toScale(4, RoundingMode::HalfUp))->toBe('0.0119');
});

it('mantém o período de venda automático do mês com as vendas dos fechamentos', function () {
    $dia3 = fechar('2026-11-03', '325.00');
    $dia3->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '60']);
    $dia4 = fechar('2026-11-04', '130.00');
    $dia4->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '40']);

    $periodo = PeriodoVenda::query()->where('automatico', true)->firstOrFail();

    expect($periodo->nome)->toBe('Fechamentos — Novembro/2026')
        ->and($periodo->vendas()->first()->quantidade)->toBe('100.000');

    $dia4->update(['data' => '2026-12-01']);

    expect($periodo->vendas()->first()->quantidade)->toBe('60.000')
        ->and(PeriodoVenda::query()->where('automatico', true)->count())->toBe(2);

    $dia3->delete();

    expect(PeriodoVenda::query()->whereKey($periodo->id)->exists())->toBeFalse();
});

it('não deixa excluir produto com venda em fechamento', function () {
    fechar('2026-11-03', '325.00')->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '1']);

    $this->cafe->delete();
})->throws(LogicException::class);

it('recalcula pesos pelas médias reais e avisa os dias sem dados', function () {
    fechar('2026-11-03', '300.00'); // terça
    fechar('2026-11-07', '600.00'); // sábado

    $r = $this->servico->pesosReais(hoje: CarbonImmutable::parse('2026-11-08'));

    expect($r['pesos'])->toBe([2 => '0.67', 6 => '1.33'])
        ->and($r['faltam'])->toBe([3, 4, 5, 0])
        ->and($r['fechamentos'])->toBe(2);
});

it('usa o ticket real do mês quando há atendimentos lançados', function () {
    fechar('2026-11-03', '300.00', ['num_vendas' => 20]);
    Configuracao::definir(Configuracao::TICKET_MEDIO_ESTIMADO, '18');

    $hoje = $this->servico->hoje(CarbonImmutable::parse('2026-11-04'));

    expect($hoje['ticketReal'])->toBeTrue()
        ->and((string) $hoje['ticket']->toScale(2, RoundingMode::HalfUp))->toBe('15.00');
});
