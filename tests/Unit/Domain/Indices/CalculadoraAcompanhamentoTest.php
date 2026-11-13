<?php

use App\Domain\Indices\CalculadoraAcompanhamento;
use App\Domain\Indices\DadosFechamento;
use App\Domain\Indices\DadosSobra;
use App\Domain\Indices\DestinoSobra;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

function d(string $data): DateTimeImmutable
{
    return new DateTimeImmutable($data);
}

/** 22 dias abertos (seg–sex de 01 a 30/03/2027), meta de 300 por dia. */
function metasMarco(): array
{
    $metas = [];

    for ($dia = d('2027-03-01'); $dia->format('n') === '3'; $dia = $dia->modify('+1 day')) {
        if ((int) $dia->format('N') <= 5) {
            $metas[] = ['data' => $dia, 'meta' => BigDecimal::of('300')];
        }
    }

    return array_slice($metas, 0, 22);
}

/** 10 dias abertos fechados com 300 cada = 3.000 (caso 5.13). */
function fechamentosMarco(): array
{
    return array_map(
        fn (array $dia) => new DadosFechamento($dia['data'], '300.00', numVendas: 20, horasAbertas: '8'),
        array_slice(metasMarco(), 0, 10),
    );
}

it('projeta o fechamento do mês pelo realizado (caso 5.13)', function () {
    // 10º dia aberto = 12/03; hoje = 12/03 com fechamento lançado
    $r = CalculadoraAcompanhamento::doMes(metasMarco(), fechamentosMarco(), d('2027-03-12'));

    expect(metasMarco())->toHaveCount(22)
        ->and((string) $r->realizado)->toBe('3000.00')
        ->and($r->diasConsiderados)->toBe(10)
        ->and((string) $r->projecao->toScale(2, RoundingMode::HalfUp))->toBe('6600.00')
        ->and((string) $r->metaAteHoje)->toBe('3000')
        ->and((string) $r->atingimentoAcumulado->toScale(4, RoundingMode::HalfUp))->toBe('1.0000')
        ->and((string) $r->metaMes)->toBe('6600');
});

it('conta como zero o dia aberto que passou sem fechamento', function () {
    $fechamentos = fechamentosMarco();
    unset($fechamentos[4]); // 05/03 sem lançamento

    $r = CalculadoraAcompanhamento::doMes(metasMarco(), $fechamentos, d('2027-03-12'));

    expect((string) $r->realizado)->toBe('2700.00')
        ->and($r->diasConsiderados)->toBe(10)
        ->and($r->diasSemFechamento)->toBe(['2027-03-05'])
        ->and((string) $r->atingimentoAcumulado->toScale(4, RoundingMode::HalfUp))->toBe('0.9000');
});

it('não conta hoje enquanto o fechamento não é lançado', function () {
    $fechamentos = array_slice(fechamentosMarco(), 0, 9);

    $r = CalculadoraAcompanhamento::doMes(metasMarco(), $fechamentos, d('2027-03-12'));

    expect($r->diasConsiderados)->toBe(9)
        ->and($r->diasSemFechamento)->toBe([])
        ->and((string) $r->metaAteHoje)->toBe('2700');
});

it('inclui fechamento em dia extra (fora dos dias abertos) sem meta', function () {
    $fechamentos = [...fechamentosMarco(), new DadosFechamento(d('2027-03-06'), '150.00')];

    $r = CalculadoraAcompanhamento::doMes(metasMarco(), $fechamentos, d('2027-03-12'));
    $sabado = collect($r->linhas)->first(fn ($linha) => $linha->data->format('Y-m-d') === '2027-03-06');

    expect((string) $r->realizado)->toBe('3150.00')
        ->and($r->diasConsiderados)->toBe(11)
        ->and($sabado->aberto)->toBeFalse()
        ->and($sabado->meta)->toBeNull()
        ->and($sabado->atingimento)->toBeNull();
});

it('calcula linha a linha: atingimento e acumulados', function () {
    $fechamentos = [new DadosFechamento(d('2027-03-01'), '240.00'), new DadosFechamento(d('2027-03-02'), '420.00')];

    $r = CalculadoraAcompanhamento::doMes(metasMarco(), $fechamentos, d('2027-03-02'));
    [$seg, $ter, $qua] = $r->linhas;

    expect((string) $seg->atingimento->toScale(2, RoundingMode::HalfUp))->toBe('0.80')
        ->and((string) $ter->realizadoAcumulado)->toBe('660.00')
        ->and((string) $ter->metaAcumulada)->toBe('600')
        ->and($qua->realizado)->toBeNull()
        ->and($qua->passado)->toBeFalse();
});

it('calcula ticket médio real e faturamento por hora só com os dias informados', function () {
    $fechamentos = [
        new DadosFechamento(d('2027-03-01'), '300.00', numVendas: 20, horasAbertas: '8'),
        new DadosFechamento(d('2027-03-02'), '360.00', numVendas: 20),
        new DadosFechamento(d('2027-03-03'), '100.00'),
    ];

    $r = CalculadoraAcompanhamento::doMes(metasMarco(), $fechamentos, d('2027-03-03'));

    // ticket = 660 ÷ 40; por hora = 300 ÷ 8
    expect((string) $r->ticketMedio->toScale(2, RoundingMode::HalfUp))->toBe('16.50')
        ->and((string) $r->faturamentoPorHora->toScale(2, RoundingMode::HalfUp))->toBe('37.50');
});

it('não divide por zero sem fechamentos', function () {
    $r = CalculadoraAcompanhamento::doMes(metasMarco(), [], d('2027-02-20'));

    expect($r->realizado->isZero())->toBeTrue()
        ->and($r->projecao)->toBeNull()
        ->and($r->atingimentoAcumulado)->toBeNull()
        ->and($r->ticketMedio)->toBeNull()
        ->and($r->faturamentoPorHora)->toBeNull();
});

it('calcula a perda real só com as sobras descartadas', function () {
    $sobras = [
        new DadosSobra('Pão de queijo', '10', '0.850000', DestinoSobra::Descarte),
        new DadosSobra('Bolo (fatia)', '2', '1.500000', DestinoSobra::Descarte),
        new DadosSobra('Pão de queijo', '5', '0.850000', DestinoSobra::Consumo),
        new DadosSobra('Focaccia', '3', '2.000000', DestinoSobra::Reaproveitado),
    ];

    $perda = CalculadoraAcompanhamento::perda($sobras, '1150');

    // (10 × 0,85 + 2 × 1,50) = 11,50 ÷ 1.150 = 1%
    expect((string) $perda->custoDescartado)->toBe('11.500000')
        ->and((string) $perda->custoConsumo)->toBe('4.250000')
        ->and((string) $perda->percentual->toScale(4, RoundingMode::HalfUp))->toBe('0.0100')
        ->and(CalculadoraAcompanhamento::perda($sobras, '0')->percentual)->toBeNull();
});

it('recalcula os pesos dos dias da semana pelas médias reais', function () {
    // ter–sex 300, sáb 600, dom 450 → média das médias 375 → 0,8 / 1,6 / 1,2
    $fechamentos = [];

    foreach (['2027-03-02', '2027-03-03', '2027-03-04', '2027-03-05'] as $data) {
        $fechamentos[] = new DadosFechamento(d($data), '280.00');
        $fechamentos[] = new DadosFechamento(d($data)->modify('+7 days'), '320.00');
    }

    $fechamentos[] = new DadosFechamento(d('2027-03-06'), '600.00');
    $fechamentos[] = new DadosFechamento(d('2027-03-07'), '450.00');

    $pesos = CalculadoraAcompanhamento::pesosPorMedia($fechamentos);

    expect($pesos)->toBe([0 => '1.20', 2 => '0.80', 3 => '0.80', 4 => '0.80', 5 => '0.80', 6 => '1.60'])
        ->and(CalculadoraAcompanhamento::pesosPorMedia([]))->toBe([]);
});

it('compara os dias da semana: médias, atingimento e resultado contra o custo fixo do dia', function () {
    $fechamentos = [
        new DadosFechamento(d('2027-03-02'), '280.00', numVendas: 20), // terça
        new DadosFechamento(d('2027-03-09'), '320.00', numVendas: 20), // terça
        new DadosFechamento(d('2027-03-06'), '600.00', numVendas: 30), // sábado
    ];
    $metas = ['2027-03-02' => BigDecimal::of('300'), '2027-03-09' => BigDecimal::of('300'), '2027-03-06' => BigDecimal::of('500')];

    // MC 0,6585; custo fixo por dia 164,09
    $linhas = CalculadoraAcompanhamento::porDiaDaSemana($fechamentos, $metas, '0.6585', '164.09');
    $terca = $linhas[0];
    $sabado = $linhas[1];

    expect(array_map(fn ($l) => $l->diaSemana, $linhas))->toBe([2, 6])
        ->and($terca->dias)->toBe(2)
        ->and((string) $terca->faturamentoMedio->toScale(2, RoundingMode::HalfUp))->toBe('300.00')
        ->and((string) $terca->ticketMedio->toScale(2, RoundingMode::HalfUp))->toBe('15.00')
        ->and((string) $terca->atingimento->toScale(4, RoundingMode::HalfUp))->toBe('1.0000')
        // 300 × 0,6585 = 197,55 − 164,09 = 33,46
        ->and((string) $terca->margemContribuicao->toScale(2, RoundingMode::HalfUp))->toBe('197.55')
        ->and((string) $terca->resultado->toScale(2, RoundingMode::HalfUp))->toBe('33.46')
        ->and((string) $sabado->atingimento->toScale(2, RoundingMode::HalfUp))->toBe('1.20')
        ->and(CalculadoraAcompanhamento::porDiaDaSemana([], [], '0.6585', null))->toBe([]);
});
