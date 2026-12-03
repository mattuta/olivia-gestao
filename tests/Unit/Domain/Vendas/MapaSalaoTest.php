<?php

use App\Domain\Vendas\MapaSalao;
use App\Domain\Vendas\SituacaoMesa;
use App\Domain\Vendas\VendaInvalida;
use Carbon\CarbonImmutable;

$agora = fn () => CarbonImmutable::parse('2026-12-03 19:40');

it('situação da mesa: conta aberta manda, reserva só vale no dia (19.18)', function () use ($agora) {
    expect(MapaSalao::situacao(false, null, $agora()))->toBe(SituacaoMesa::Livre)
        ->and(MapaSalao::situacao(true, null, $agora()))->toBe(SituacaoMesa::Ocupada)
        ->and(MapaSalao::situacao(true, CarbonImmutable::parse('2026-12-03 20:00'), $agora()))->toBe(SituacaoMesa::Ocupada)
        ->and(MapaSalao::situacao(false, CarbonImmutable::parse('2026-12-03 20:00'), $agora()))->toBe(SituacaoMesa::Reservada)
        ->and(MapaSalao::situacao(false, CarbonImmutable::parse('2026-12-03 19:00'), $agora()))->toBe(SituacaoMesa::Reservada)
        // reserva de ontem (ou de outro dia) não vale mais
        ->and(MapaSalao::situacao(false, CarbonImmutable::parse('2026-12-02 20:00'), $agora()))->toBe(SituacaoMesa::Livre)
        ->and(MapaSalao::situacao(false, CarbonImmutable::parse('2026-12-04 20:00'), $agora()))->toBe(SituacaoMesa::Livre);
});

it('atraso da reserva em minutos, só depois do horário e só no dia (19.18)', function () use ($agora) {
    expect(MapaSalao::minutosAtraso(CarbonImmutable::parse('2026-12-03 20:00'), $agora()))->toBe(0)
        ->and(MapaSalao::minutosAtraso(CarbonImmutable::parse('2026-12-03 19:40'), $agora()))->toBe(0)
        ->and(MapaSalao::minutosAtraso(CarbonImmutable::parse('2026-12-03 19:15'), $agora()))->toBe(25)
        ->and(MapaSalao::minutosAtraso(CarbonImmutable::parse('2026-12-03 18:00'), $agora()))->toBe(100)
        ->and(MapaSalao::minutosAtraso(CarbonImmutable::parse('2026-12-02 18:00'), $agora()))->toBe(0)
        ->and(MapaSalao::minutosAtraso(null, $agora()))->toBe(0);
});

it('criar de X a Y pula os números que já existem (19.19)', function () {
    expect(MapaSalao::numerosParaCriar(1, 6, ['2', ' 5 ', 'Varanda 1']))->toBe(['1', '3', '4', '6'])
        ->and(MapaSalao::numerosParaCriar(3, 3, []))->toBe(['3'])
        ->and(MapaSalao::numerosParaCriar(1, 2, ['1', '2']))->toBe([]);
});

it('faixa inválida é recusada', function (int $de, int $ate) {
    expect(fn () => MapaSalao::numerosParaCriar($de, $ate, []))->toThrow(VendaInvalida::class);
})->with([
    'começa em zero' => [0, 5],
    'fim antes do início' => [5, 4],
    'mais de 100' => [1, 101],
]);

it('normaliza o número da mesa', function () {
    expect(MapaSalao::normalizarNumero('  Varanda   2 '))->toBe('Varanda 2')
        ->and(fn () => MapaSalao::normalizarNumero('   '))->toThrow(VendaInvalida::class);
});
