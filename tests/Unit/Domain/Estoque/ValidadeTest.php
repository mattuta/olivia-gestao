<?php

use App\Domain\Estoque\CalculadoraValidade;
use App\Domain\Estoque\DadosLote;
use App\Domain\Estoque\SituacaoValidade;
use Brick\Math\BigDecimal;

function loteLeite(int $id, string $data, string $ml, ?string $validade, bool $encerrado = false): DadosLote
{
    return new DadosLote($id, $data, $ml, $validade, $encerrado, $id);
}

it('o saldo fica com as compras mais novas: a mais antiga sai primeiro (caso 20.1)', function () {
    // 3 compras de 2000 ml; saldo 2500 ml → a do dia 5 tem 2000, a do dia 3 tem 500, a do dia 1 acabou
    $lotes = CalculadoraValidade::lotes(BigDecimal::of('2500'), [
        loteLeite(1, '2026-12-01', '2000', '2026-12-06'),
        loteLeite(2, '2026-12-03', '2000', '2026-12-08'),
        loteLeite(3, '2026-12-05', '2000', '2026-12-15'),
    ], '2026-12-06', 3);

    expect(array_map(fn ($lote) => [$lote->id, (string) $lote->restante, $lote->dias, $lote->situacao], $lotes))->toBe([
        [2, '500', 2, SituacaoValidade::Vencendo],
        [3, '2000', 9, SituacaoValidade::Ok],
    ]);
});

it('classifica vencido, vence hoje, vencendo e ok pelos dias de aviso', function () {
    expect(CalculadoraValidade::situacao(-1, 3))->toBe(SituacaoValidade::Vencido)
        ->and(CalculadoraValidade::situacao(0, 3))->toBe(SituacaoValidade::VenceHoje)
        ->and(CalculadoraValidade::situacao(3, 3))->toBe(SituacaoValidade::Vencendo)
        ->and(CalculadoraValidade::situacao(4, 3))->toBe(SituacaoValidade::Ok)
        ->and(CalculadoraValidade::situacao(1, 0))->toBe(SituacaoValidade::Ok)
        ->and(CalculadoraValidade::dias('2026-12-06', '2026-12-01'))->toBe(-5)
        ->and(SituacaoValidade::Vencido->rotulo(-1))->toBe('Venceu ontem')
        ->and(SituacaoValidade::Vencendo->rotulo(1))->toBe('Vence amanhã');
});

it('compra sem validade também consome o saldo, mas não aparece', function () {
    // a compra mais nova (sem validade) fica com 1000 dos 1500; a com validade, com 500
    $lotes = CalculadoraValidade::lotes(BigDecimal::of('1500'), [
        loteLeite(1, '2026-12-01', '1000', '2026-12-04'),
        loteLeite(2, '2026-12-02', '1000', null),
    ], '2026-12-06', 3);

    expect($lotes)->toHaveCount(1)
        ->and((string) $lotes[0]->restante)->toBe('500')
        ->and($lotes[0]->situacao)->toBe(SituacaoValidade::Vencido);
});

it('lote encerrado fica com a sua parte e não traz de volta um mais antigo', function () {
    $lotes = CalculadoraValidade::lotes(BigDecimal::of('2000'), [
        loteLeite(1, '2026-12-01', '1000', '2026-12-05'),
        loteLeite(2, '2026-12-03', '1000', '2026-12-07', encerrado: true),
        loteLeite(3, '2026-12-05', '1000', '2026-12-10'),
    ], '2026-12-06', 3);

    expect(array_map(fn ($lote) => $lote->id, $lotes))->toBe([3]);
});

it('saldo zero ou negativo não deixa nada na lista; mesmo dia desempata pela ordem', function () {
    $lotes = [loteLeite(1, '2026-12-05', '1000', '2026-12-07'), loteLeite(2, '2026-12-05', '1000', '2026-12-08')];

    expect(CalculadoraValidade::lotes(BigDecimal::of('-50'), $lotes, '2026-12-06', 3))->toBe([])
        ->and(array_map(fn ($lote) => [$lote->id, (string) $lote->restante], CalculadoraValidade::lotes(BigDecimal::of('300'), $lotes, '2026-12-06', 3)))
        ->toBe([[2, '300']]);
});
