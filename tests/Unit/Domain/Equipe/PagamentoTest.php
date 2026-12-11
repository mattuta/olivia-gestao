<?php

use App\Domain\Equipe\CalculadoraPagamento;
use App\Domain\Equipe\CustoEquipe;
use App\Domain\Equipe\DadosLancamento;
use App\Domain\Equipe\DadosRemuneracao;
use App\Domain\Equipe\DadosTurno;
use App\Domain\Equipe\FormaRemuneracao;
use App\Domain\Equipe\Presenca;
use App\Domain\Equipe\TipoLancamento;
use App\Domain\Equipe\Turnos;

function rem(FormaRemuneracao $forma, string $valor, string $inicio, ?string $fim = null): DadosRemuneracao
{
    return new DadosRemuneracao($forma, $valor, '0', new DateTimeImmutable($inicio), $fim ? new DateTimeImmutable($fim) : null);
}

function turno(string $data, ?Presenca $presenca, string $horas = '6'): DadosTurno
{
    return new DadosTurno(new DateTimeImmutable($data), $presenca, $horas);
}

it('calcula as horas do turno, com intervalo e passando da meia-noite (caso 21.4)', function () {
    expect((string) Turnos::horas('08:00', '14:00'))->toBe('6.00')
        ->and((string) Turnos::horas('09:00', '17:30', 30))->toBe('8.00')
        ->and((string) Turnos::horas('22:00', '02:00'))->toBe('4.00')
        ->and((string) Turnos::horas('07:10', '11:00'))->toBe('3.83')
        ->and(fn () => Turnos::horas('08:00', '09:00', 60))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Turnos::horas('8h', '09:00'))->toThrow(InvalidArgumentException::class);
});

it('diarista: uma diária por dia trabalhado, falta fora, extras e descontos (caso 21.5)', function () {
    $r = CalculadoraPagamento::calcular('2026-12', [rem(FormaRemuneracao::Diaria, '120.00', '2026-11-01')], null, null, [
        turno('2026-12-01', Presenca::Trabalhou),
        turno('2026-12-02', Presenca::Trabalhou),
        turno('2026-12-03', Presenca::Faltou),
        // dois turnos no mesmo dia = uma diária
        turno('2026-12-04', Presenca::Trabalhou, '4'),
        turno('2026-12-04', Presenca::Trabalhou, '3'),
        turno('2026-12-05', null),
        // fora do mês
        turno('2026-11-30', Presenca::Trabalhou),
    ], [
        new DadosLancamento(TipoLancamento::Extra, 'Domingo extra', '30.00'),
        new DadosLancamento(TipoLancamento::Desconto, 'Adiantamento', '100.00'),
    ]);

    expect((string) $r->base)->toBe('360.00')
        ->and($r->linhas[0]->descricao)->toBe('3 diária(s)')
        ->and((string) $r->extras)->toBe('30.00')
        ->and((string) $r->descontos)->toBe('100.00')
        ->and((string) $r->total)->toBe('290.00')
        ->and($r->diasTrabalhados)->toBe(3)
        ->and((string) $r->horasTrabalhadas)->toBe('19')
        ->and($r->faltas)->toBe(1)
        ->and($r->aConferir)->toBe(1)
        ->and($r->avisos)->toBe(['1 turno(s) da escala a conferir.']);
});

it('por hora: cada turno pelo valor vigente no dia (caso 21.5)', function () {
    $r = CalculadoraPagamento::calcular('2026-12', [
        rem(FormaRemuneracao::Hora, '15.00', '2026-11-01', '2026-12-15'),
        rem(FormaRemuneracao::Hora, '18.00', '2026-12-16'),
    ], null, null, [
        turno('2026-12-10', Presenca::Trabalhou, '8.00'),
        turno('2026-12-20', Presenca::Trabalhou, '5.50'),
    ], []);

    expect(array_map(fn ($l) => [$l->descricao, (string) $l->valor], $r->linhas))->toBe([
        ['8 hora(s)', '120.00'],
        ['5,5 hora(s)', '99.00'],
    ])->and((string) $r->total)->toBe('219.00');
});

it('mensal: cheio, proporcional à admissão e dividido quando o valor muda no mês (caso 21.6)', function () {
    $cheio = CalculadoraPagamento::calcular('2026-12', [rem(FormaRemuneracao::Mensal, '2000.00', '2026-01-01')], null, null, [], []);
    $admitida = CalculadoraPagamento::calcular('2026-12', [rem(FormaRemuneracao::Mensal, '2000.00', '2026-12-10')], new DateTimeImmutable('2026-12-10'), null, [], []);
    $reajuste = CalculadoraPagamento::calcular('2026-12', [
        rem(FormaRemuneracao::Mensal, '1800.00', '2026-01-01', '2026-12-14'),
        rem(FormaRemuneracao::Mensal, '2000.00', '2026-12-15'),
    ], null, null, [], []);
    $saiu = CalculadoraPagamento::calcular('2026-12', [rem(FormaRemuneracao::Mensal, '2000.00', '2026-01-01')], null, new DateTimeImmutable('2026-12-20'), [], []);
    $foraDoMes = CalculadoraPagamento::calcular('2026-12', [rem(FormaRemuneracao::Mensal, '2000.00', '2027-01-01')], null, null, [], []);

    expect((string) $cheio->total)->toBe('2000.00')
        ->and($cheio->linhas[0]->descricao)->toBe('Mês cheio')
        ->and((string) $admitida->total)->toBe('1419.35')
        ->and($admitida->linhas[0]->descricao)->toBe('22 de 31 dias (10/12 a 31/12)')
        ->and(array_map(fn ($l) => (string) $l->valor, $reajuste->linhas))->toBe(['812.90', '1096.77'])
        ->and((string) $reajuste->total)->toBe('1909.67')
        ->and((string) $saiu->total)->toBe('1290.32')
        ->and($foraDoMes->linhas)->toBe([]);
});

it('avisa dia trabalhado sem remuneração e calcula o custo previsto da escala', function () {
    $r = CalculadoraPagamento::calcular('2026-12', [rem(FormaRemuneracao::Diaria, '120.00', '2026-12-10')], null, null, [
        turno('2026-12-05', Presenca::Trabalhou),
        turno('2026-12-12', Presenca::Trabalhou),
    ], []);

    expect((string) $r->total)->toBe('120.00')
        ->and($r->avisos)->toBe(['1 dia(s) trabalhado(s) sem remuneração cadastrada: não entram no pagamento.']);

    // diária 120 em 2 dias (um com 2 turnos) + hora 15 × 4,5 h; a falta não conta
    expect((string) CalculadoraPagamento::custoTurnos([rem(FormaRemuneracao::Diaria, '120.00', '2026-01-01')], [
        turno('2026-12-14', null), turno('2026-12-14', null), turno('2026-12-15', null), turno('2026-12-16', Presenca::Faltou),
    ]))->toBe('240.00')
        ->and((string) CalculadoraPagamento::custoTurnos([rem(FormaRemuneracao::Hora, '15.00', '2026-01-01')], [turno('2026-12-14', null, '4.50')]))->toBe('67.50')
        ->and((string) CalculadoraPagamento::custoTurnos([rem(FormaRemuneracao::Mensal, '2000.00', '2026-01-01')], [turno('2026-12-14', null)]))->toBe('0');
});

it('custo previsto da equipe no mês, com encargos (caso 21.7)', function () {
    // mensal 2.000 + 20% de encargos, mês cheio
    expect((string) CustoEquipe::previstoNoMes('2026-12', [
        new DadosRemuneracao(FormaRemuneracao::Mensal, '2000.00', '0.20', new DateTimeImmutable('2026-01-01')),
    ], null, null, [], 0))->toBe('2400.00');

    // diária 120 em 3 dias por semana, média de 2 semanas de referência → 360/semana × 31 ÷ 7
    $referencia = [];
    foreach (['2026-11-23', '2026-11-24', '2026-11-25', '2026-11-30', '2026-12-01', '2026-12-02'] as $dia) {
        $referencia[] = turno($dia, Presenca::Trabalhou);
    }
    $referencia[] = turno('2026-12-03', Presenca::Faltou);

    expect((string) CustoEquipe::previstoNoMes('2026-12', [rem(FormaRemuneracao::Diaria, '120.00', '2026-01-01')], null, null, $referencia, 2))->toBe('1594.29')
        // sem semanas de referência: a escala do próprio mês, como está
        ->and((string) CustoEquipe::previstoNoMes('2026-12', [rem(FormaRemuneracao::Diaria, '120.00', '2026-01-01')], null, null, array_slice($referencia, 3), 0))->toBe('360.00')
        // desligada antes do mês: nada
        ->and((string) CustoEquipe::previstoNoMes('2026-12', [rem(FormaRemuneracao::Diaria, '120.00', '2026-01-01')], null, new DateTimeImmutable('2026-11-30'), $referencia, 2))->toBe('0')
        // mensal desligada no dia 20: proporcional
        ->and((string) CustoEquipe::previstoNoMes('2026-12', [rem(FormaRemuneracao::Mensal, '2000.00', '2026-01-01')], null, new DateTimeImmutable('2026-12-20'), [], 0))->toBe('1290.32');
});
