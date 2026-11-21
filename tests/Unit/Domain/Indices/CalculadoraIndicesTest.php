<?php

use App\Domain\Indices\CalculadoraIndices;
use App\Domain\Indices\Calendario;
use App\Domain\Indices\Cenario;
use App\Domain\Indices\DadosContaFixa;
use App\Domain\Indices\DadosEquipamento;
use App\Domain\Indices\DadosMeioPagamento;
use App\Domain\Indices\ParametrosIndices;
use App\Domain\Indices\Recorrencia;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/** Cenário de 05-casos-de-teste.md, seção 5 (abertura em 01/01/2027). */
function contasCenario5(): array
{
    $abertura = new DateTimeImmutable('2027-01-01');

    return [
        new DadosContaFixa('Aluguel', 'Ocupação', '1000.00', Recorrencia::Mensal, $abertura, new DateTimeImmutable('2027-06-30')),
        new DadosContaFixa('Aluguel', 'Ocupação', '1200.00', Recorrencia::Mensal, new DateTimeImmutable('2027-07-01')),
        new DadosContaFixa('DAS', 'Impostos', '80.00', Recorrencia::Mensal, $abertura),
        new DadosContaFixa('Energia', 'Utilidades', '250.00', Recorrencia::Mensal, $abertura),
        new DadosContaFixa('Água', 'Utilidades', '80.00', Recorrencia::Mensal, $abertura),
        new DadosContaFixa('Internet', 'Utilidades', '100.00', Recorrencia::Mensal, $abertura),
        new DadosContaFixa('Pró-labore', 'Pessoas', '2000.00', Recorrencia::Mensal, $abertura),
    ];
}

function equipamentosCenario5(): array
{
    return [new DadosEquipamento('Equipamentos', '6000.00', new DateTimeImmutable('2027-01-01'), 60)];
}

function meiosCenario5(): array
{
    return [
        new DadosMeioPagamento('Pix', '0', '0.50'),
        new DadosMeioPagamento('Débito', '0.015', '0.30'),
        new DadosMeioPagamento('Crédito', '0.035', '0.20'),
    ];
}

function parametrosCenario5(string $custosFixos = '3610', int $diasAbertos = 22): ParametrosIndices
{
    return new ParametrosIndices(
        custosFixos: $custosFixos,
        cmv: '0.30',
        taxaMedia: (string) CalculadoraIndices::taxaMedia(meiosCenario5()),
        perdas: '0.03',
        lucroDesejado: '1500',
        diasAbertos: $diasAbertos,
        ticketMedio: '18',
    );
}

function duas(?BigDecimal $valor): string
{
    return (string) $valor->toScale(2, RoundingMode::HalfUp);
}

it('soma as contas fixas vigentes e a depreciação do mês 1 (caso 5.1)', function () {
    $fixos = CalculadoraIndices::custosFixos(contasCenario5(), equipamentosCenario5(), 2027, 1);

    expect(duas($fixos->total))->toBe('3610.00')
        ->and($fixos->linhas)->toHaveCount(7)
        ->and(duas($fixos->depreciacao))->toBe('100.00');
});

it('calcula a taxa média ponderada dos meios de pagamento (caso 5.2)', function () {
    $taxa = CalculadoraIndices::taxaMedia(meiosCenario5());

    expect((string) $taxa->toScale(4, RoundingMode::HalfUp))->toBe('0.0115')
        ->and((string) CalculadoraIndices::somaParticipacoes(meiosCenario5()))->toBe('1.00');
});

it('calcula MC, ponto de equilíbrio, metas e clientes por dia (casos 5.3 a 5.7)', function () {
    $r = CalculadoraIndices::calcular(parametrosCenario5());

    expect((string) $r->mc->toScale(4, RoundingMode::HalfUp))->toBe('0.6585')
        ->and(duas($r->pontoEquilibrio))->toBe('5482.16')
        ->and(duas($r->metaMes))->toBe('7760.06')
        ->and(duas($r->metaDia))->toBe('352.73')
        ->and($r->clientesDia)->toBe(20)
        ->and(duas($r->pontoEquilibrioDia))->toBe('249.19')
        ->and(duas($r->custoFixoPorDia))->toBe('164.09')
        ->and($r->possivel)->toBeTrue();
});

it('distribui a meta do dia pelos pesos dos dias da semana (caso 5.8)', function () {
    // Fevereiro/2027 começa numa segunda: 4 de cada dia; aberto ter–dom
    $dias = Calendario::diasAbertos(2027, 2, [2, 3, 4, 5, 6, 0]);
    $pesos = [0 => '1.5', 1 => '1', 2 => '1', 3 => '1', 4 => '1', 5 => '1', 6 => '2'];
    $soma = Calendario::somaPesos($dias, $pesos);
    $metaMes = CalculadoraIndices::calcular(parametrosCenario5(diasAbertos: count($dias)))->metaMes;

    expect($dias)->toHaveCount(24)
        ->and((string) $soma)->toBe('30.0')
        ->and(duas(CalculadoraIndices::metaDiaPorPeso($metaMes, $pesos[2], $soma)))->toBe('258.67')
        ->and(duas(CalculadoraIndices::metaDiaPorPeso($metaMes, $pesos[6], $soma)))->toBe('517.34')
        ->and(duas(CalculadoraIndices::metaDiaPorPeso($metaMes, $pesos[0], $soma)))->toBe('388.00');
});

it('pega o aluguel novo pela vigência no mês 7 (caso 5.9)', function () {
    $fixos = CalculadoraIndices::custosFixos(contasCenario5(), equipamentosCenario5(), 2027, 7);
    $r = CalculadoraIndices::calcular(parametrosCenario5((string) $fixos->total));

    expect(duas($fixos->total))->toBe('3810.00')
        ->and(duas($r->pontoEquilibrio))->toBe('5785.88');
});

it('calcula margem de segurança e lucro projetado (casos 5.10 e 5.11)', function () {
    $r = CalculadoraIndices::calcular(parametrosCenario5());

    expect((string) CalculadoraIndices::margemSeguranca('6500', $r->pontoEquilibrio)->toScale(4, RoundingMode::HalfUp))->toBe('0.1566')
        ->and(duas(CalculadoraIndices::lucroProjetado('6500', $r->mc, '3610')))->toBe('670.25');
});

it('calcula o payback pelo caixa com faturamento igual à meta (caso 5.12)', function () {
    $r = CalculadoraIndices::calcular(parametrosCenario5());
    $lucro = CalculadoraIndices::lucroProjetado($r->metaMes, $r->mc, '3610');

    // 15.000 ÷ (1.500 de lucro + 100 de depreciação)
    expect(duas($lucro))->toBe('1500.00')
        ->and((string) CalculadoraIndices::payback('15000', $lucro, '100')->toScale(1, RoundingMode::HalfUp))->toBe('9.4')
        ->and((string) CalculadoraIndices::payback('15000', '1500', '100'))->toBe('9.3750000000')
        ->and((string) CalculadoraIndices::payback('15000', '1500'))->toBe('10.0000000000');
});

it('paga o investimento pelo caixa mesmo com lucro negativo (caso 5.19)', function () {
    expect((string) CalculadoraIndices::payback('15000', '-50', '100'))->toBe('300.0000000000');
});

it('projeta o fechamento do mês pelo ritmo atual (caso 5.13)', function () {
    expect(duas(CalculadoraIndices::projecaoFechamento('3000', 10, 22)))->toBe('6600.00')
        ->and(CalculadoraIndices::projecaoFechamento('0', 0, 22))->toBeNull();
});

it('divide a conta anual por 12 (caso 5.14)', function () {
    $fixos = CalculadoraIndices::custosFixos([
        new DadosContaFixa('Alvará', 'Impostos', '600.00', Recorrencia::Anual, new DateTimeImmutable('2027-01-01')),
    ], [], 2027, 3);

    expect(duas($fixos->total))->toBe('50.00')
        ->and(duas($fixos->linhas[0]->valorMensal))->toBe('50.00');
});

it('deixa a conta eventual fora da meta e do ponto de equilíbrio (caso 5.15)', function () {
    $contas = [
        ...contasCenario5(),
        new DadosContaFixa('Conserto da geladeira', 'Manutenção', '450.00', Recorrencia::Eventual, new DateTimeImmutable('2027-01-15'), new DateTimeImmutable('2027-01-15')),
    ];

    $fixos = CalculadoraIndices::custosFixos($contas, equipamentosCenario5(), 2027, 1);

    expect(duas($fixos->total))->toBe('3610.00')
        ->and(duas($fixos->eventuais))->toBe('450.00')
        ->and(collect($fixos->linhas)->pluck('nome'))->not->toContain('Conserto da geladeira');
});

it('não calcula payback sem lucro (caso 5.16)', function () {
    expect(CalculadoraIndices::payback('15000', '0'))->toBeNull()
        ->and(CalculadoraIndices::payback('15000', '-200'))->toBeNull()
        ->and(CalculadoraIndices::payback('15000', '-200', '100'))->toBeNull()
        ->and(CalculadoraIndices::payback('15000', '-100', '100'))->toBeNull();
});

it('marca ponto de equilíbrio impossível quando a MC não é positiva', function () {
    $r = CalculadoraIndices::calcular(new ParametrosIndices('3610', cmv: '0.80', taxaMedia: '0.10', perdas: '0.10', lucroDesejado: '0', diasAbertos: 22));

    expect($r->possivel)->toBeFalse()
        ->and($r->mc->isZero())->toBeTrue()
        ->and($r->pontoEquilibrio)->toBeNull()
        ->and($r->metaMes)->toBeNull()
        ->and($r->metaDia)->toBeNull()
        ->and($r->clientesDia)->toBeNull();
});

it('não divide por zero sem dias abertos nem ticket médio', function () {
    $r = CalculadoraIndices::calcular(parametrosCenario5(diasAbertos: 0));
    $semTicket = CalculadoraIndices::calcular(new ParametrosIndices('3610', '0.30', '0.0115', '0.03', '1500', 22));

    expect($r->metaDia)->toBeNull()
        ->and($r->custoFixoPorDia)->toBeNull()
        ->and($r->metaMes)->not->toBeNull()
        ->and($semTicket->clientesDia)->toBeNull();
});

it('só deprecia o equipamento durante a vida útil e se entra no ponto de equilíbrio', function () {
    $equipamentos = [
        new DadosEquipamento('Máquina', '1200.00', new DateTimeImmutable('2027-03-10'), 36),
        new DadosEquipamento('Freezer pessoal', '3000.00', new DateTimeImmutable('2027-01-01'), 30, entraNoPe: false),
    ];

    $antes = CalculadoraIndices::custosFixos([], $equipamentos, 2027, 2);
    $primeiro = CalculadoraIndices::custosFixos([], $equipamentos, 2027, 3);
    $ultimo = CalculadoraIndices::custosFixos([], $equipamentos, 2030, 2);
    $depois = CalculadoraIndices::custosFixos([], $equipamentos, 2030, 3);

    expect($antes->total->isZero())->toBeTrue()
        ->and(duas($primeiro->total))->toBe('33.33')
        ->and(duas($ultimo->total))->toBe('33.33')
        ->and($depois->total->isZero())->toBeTrue();
});

it('ignora contas fora da vigência e conta a vigência que pega parte do mês', function () {
    $contas = [
        new DadosContaFixa('Antiga', 'Outros', '100.00', Recorrencia::Mensal, new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-12-31')),
        new DadosContaFixa('Começa dia 20', 'Outros', '70.00', Recorrencia::Mensal, new DateTimeImmutable('2027-01-20')),
        new DadosContaFixa('Futura', 'Outros', '30.00', Recorrencia::Mensal, new DateTimeImmutable('2027-02-01')),
    ];

    expect(duas(CalculadoraIndices::custosFixos($contas, [], 2027, 1)->total))->toBe('70.00');
});

it('conta dias abertos com exceções do calendário', function () {
    // Novembro/2026 (começa num domingo): ter–dom = 25 dias; fecha 15/11 (domingo) e abre 16/11 (segunda)
    $semExcecao = Calendario::diasAbertos(2026, 11, [2, 3, 4, 5, 6, 0]);
    $comExcecao = Calendario::diasAbertos(2026, 11, [2, 3, 4, 5, 6, 0], ['2026-11-15' => false, '2026-11-16' => true, '2026-12-01' => false]);

    expect($semExcecao)->toHaveCount(25)
        ->and($comExcecao)->toHaveCount(25)
        ->and(array_map(fn ($d) => $d->format('d'), $comExcecao))->not->toContain('15')
        ->and(array_map(fn ($d) => $d->format('d'), $comExcecao))->toContain('16');
});

it('numera os meses a partir da abertura', function () {
    $abertura = new DateTimeImmutable('2026-11-20');

    expect(Calendario::numeroDoMes($abertura, 2026, 11))->toBe(1)
        ->and(Calendario::numeroDoMes($abertura, 2027, 4))->toBe(6)
        ->and(Calendario::numeroDoMes($abertura, 2027, 5))->toBe(7)
        ->and(Calendario::numeroDoMes($abertura, 2026, 10))->toBeNull();
});

it('aplica um cenário: aluguel maior, preço +10% e outros dias', function () {
    $base = parametrosCenario5();
    $cenario = new Cenario(ajusteFixos: '200', variacaoPreco: '0.10', diasAbertos: 26);

    $simulado = CalculadoraIndices::calcular($cenario->aplicar($base));

    // CMV 0,30 ÷ 1,1 = 0,272727…; ticket 18 × 1,1 = 19,80
    expect((string) $cenario->aplicar($base)->custosFixos)->toBe('3810')
        ->and((string) BigDecimal::of($cenario->aplicar($base)->cmv)->toScale(4, RoundingMode::HalfUp))->toBe('0.2727')
        ->and($cenario->aplicar($base)->ticketMedio)->toBe('19.80')
        ->and($cenario->aplicar($base)->diasAbertos)->toBe(26)
        ->and(duas($simulado->pontoEquilibrio))->toBe('5555.78');
});

it('traduz a meta do dia em produtos pelo mix de vendas', function () {
    // Mix: 100 cafés a 3,25 + 50 produtos a 5,00 = 575; meta 352,73 → fator 0,6134…
    $qtds = CalculadoraIndices::traduzirMeta('352.73', [
        ['nome' => 'Café', 'quantidade' => '100', 'preco' => '3.25'],
        ['nome' => 'Produto teste', 'quantidade' => '50', 'preco' => '5.00'],
    ]);

    expect($qtds)->toBe(['Café' => 61, 'Produto teste' => 31])
        ->and(CalculadoraIndices::traduzirMeta('352.73', []))->toBe([]);
});

it('calcula a participação real dos meios pelos recebimentos (caso 5.17)', function () {
    $p = CalculadoraIndices::participacoesReais(['pix' => '600.00', 'debito' => '250.00', 'credito' => '150.00']);
    $meios = [
        new DadosMeioPagamento('Pix', '0', (string) $p['pix']),
        new DadosMeioPagamento('Débito', '0.015', (string) $p['debito']),
        new DadosMeioPagamento('Crédito', '0.035', (string) $p['credito']),
    ];

    expect(array_map('strval', $p))->toBe(['pix' => '0.6000', 'debito' => '0.2500', 'credito' => '0.1500'])
        ->and((string) CalculadoraIndices::taxaMedia($meios)->toScale(4, RoundingMode::HalfUp))->toBe('0.0090');
});

it('fecha a participação real em 100% com a sobra no maior meio (caso 5.18)', function () {
    $iguais = CalculadoraIndices::participacoesReais(['a' => '100', 'b' => '100', 'c' => '100']);
    $sobraNoMaior = CalculadoraIndices::participacoesReais(['a' => '1', 'b' => '1', 'c' => '4']);

    expect(array_map('strval', $iguais))->toBe(['a' => '0.3334', 'b' => '0.3333', 'c' => '0.3333'])
        ->and(array_map('strval', $sobraNoMaior))->toBe(['a' => '0.1667', 'b' => '0.1667', 'c' => '0.6666']);
});

it('não sugere participação sem recebimentos e aceita meio sem recebimento', function () {
    expect(CalculadoraIndices::participacoesReais([]))->toBe([])
        ->and(CalculadoraIndices::participacoesReais(['pix' => '0', 'debito' => '0']))->toBe([])
        ->and(array_map('strval', CalculadoraIndices::participacoesReais(['pix' => '80', 'dinheiro' => '0'])))->toBe(['pix' => '1.0000', 'dinheiro' => '0.0000']);
});
