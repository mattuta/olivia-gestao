<?php

use App\Models\FechamentoDiario;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Services\CardapioService;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Database\Seeders\CenarioExemploSeeder;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class, CenarioExemploSeeder::class]);
    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
    $this->pao = Produto::query()->create(['nome' => 'Pão de queijo', 'preco_venda' => '6.00', 'cmv_alvo' => '0.30', 'producao_antecipada' => true]);
    $this->pao->custosAdicionais()->create(['descricao' => 'Custo', 'valor' => '2.00']);
    $this->servico = app(CardapioService::class);
});

it('sugere a produção do dia pelas últimas 4 semanas do mesmo dia', function () {
    // terça 24/11/2026; referências 17, 10, 03/11 e 27/10
    FechamentoDiario::query()->create(['data' => '2026-11-17', 'faturamento_total' => '300'])
        ->vendas()->create(['produto_id' => $this->pao->id, 'quantidade' => '22']);
    // sem venda lançada do pão: usa produzido − sobra
    FechamentoDiario::query()->create(['data' => '2026-11-10', 'faturamento_total' => '300'])
        ->sobras()->create(['produto_id' => $this->pao->id, 'produzido' => '25', 'sobra' => '5', 'destino' => 'descarte']);
    // fechamento com vendas de outro produto: pão vendeu 0
    FechamentoDiario::query()->create(['data' => '2026-11-03', 'faturamento_total' => '300'])
        ->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '50']);
    // 27/10 sem fechamento: não entra
    // último fechamento antes do dia (23/11) deixou 4 reaproveitáveis
    FechamentoDiario::query()->create(['data' => '2026-11-23', 'faturamento_total' => '100'])
        ->sobras()->create(['produto_id' => $this->pao->id, 'produzido' => '10', 'sobra' => '4', 'destino' => 'reaproveitado']);

    $sugestoes = $this->servico->sugestaoProducao(CarbonImmutable::parse('2026-11-24'));
    $s = $sugestoes[0]['sugestao'];

    // média (22 + 20 + 0) ÷ 3 = 14; × 1,10 = 15,4; − 4 = 11,4 → 12
    expect($sugestoes)->toHaveCount(1)
        ->and($sugestoes[0]['produto']->nome)->toBe('Pão de queijo')
        ->and($s->dias)->toBe(3)
        ->and((string) $s->media->toScale(2, RoundingMode::HalfUp))->toBe('14.00')
        ->and((string) $s->reaproveitavel)->toBe('4.000')
        ->and($s->quantidade)->toBe(12)
        ->and(array_column($sugestoes[0]['historico'], 'vendido'))->toBe(['22.000', '20.000', '0', null]);
});

it('classifica o cardápio do período (ABC e matriz)', function () {
    $periodo = PeriodoVenda::query()->create(['nome' => 'Nov', 'data_inicio' => '2026-11-01', 'data_fim' => '2026-11-30']);
    $periodo->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '300']);
    $periodo->vendas()->create(['produto_id' => $this->pao->id, 'quantidade' => '150']);

    $abc = $this->servico->abc($periodo);
    $matriz = $this->servico->matriz($periodo);

    // café 2,47415 × 300 = 742,245; pão 4 × 150 = 600. Popularidade: limite 70% × 1/2 = 35%; pão tem 33%
    expect($abc[0]->nome)->toBe('Café coado 100 ml')
        ->and($abc[0]->classe)->toBe('A')
        ->and($abc[1]->classe)->toBe('C')
        ->and(collect($matriz->itens)->firstWhere('nome', 'Pão de queijo')->classificacao->rotulo())->toBe('Quebra-cabeça')
        ->and(collect($matriz->itens)->firstWhere('nome', 'Café coado 100 ml')->classificacao->rotulo())->toBe('Burro de carga');
});

it('compara os dias da semana das últimas semanas', function () {
    FechamentoDiario::query()->create(['data' => '2026-11-03', 'faturamento_total' => '280', 'num_vendas' => 20]);
    FechamentoDiario::query()->create(['data' => '2026-11-10', 'faturamento_total' => '320', 'num_vendas' => 20]);
    FechamentoDiario::query()->create(['data' => '2026-11-07', 'faturamento_total' => '600']);

    $c = $this->servico->comparativoDias(8, CarbonImmutable::parse('2026-11-12'));

    // novembro/2026: 3.610 ÷ 25 dias = 144,40 por dia aberto
    expect($c['fechamentos'])->toBe(3)
        ->and((string) $c['custoFixoPorDia']->toScale(2, RoundingMode::HalfUp))->toBe('144.40')
        ->and($c['linhas'][0]->diaSemana)->toBe(2)
        ->and((string) $c['linhas'][0]->faturamentoMedio->toScale(2, RoundingMode::HalfUp))->toBe('300.00')
        ->and($c['linhas'][1]->diaSemana)->toBe(6)
        ->and($c['linhas'][1]->ticketMedio)->toBeNull();
});
