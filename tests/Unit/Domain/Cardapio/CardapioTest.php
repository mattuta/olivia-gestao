<?php

use App\Domain\Cardapio\CalculadoraCardapio;
use App\Domain\Cardapio\ClassificacaoCardapio;
use App\Domain\Cardapio\SugestorProducao;
use App\Domain\Custos\CalculadoraCmvGeral;
use App\Domain\Custos\ItemMix;
use Brick\Math\RoundingMode;

/**
 * Mix de exemplo (sem taxas): margem unitária = preço − custo.
 * Café 3,25−0,78 = 2,47 × 300 = 741 · Pão de queijo 6−2 = 4 × 150 = 600 · Bolo 12−4 = 8 × 40 = 320
 * Suco 10−5 = 5 × 20 = 100 · Brownie 9−7 = 2 × 10 = 20 → total 1.781 em 520 unidades
 */
function mixCardapio(): array
{
    return CalculadoraCmvGeral::doMix([
        new ItemMix(1, 'Café', '0.78', '3.25', '300'),
        new ItemMix(2, 'Pão de queijo', '2.00', '6.00', '150'),
        new ItemMix(3, 'Bolo', '4.00', '12.00', '40'),
        new ItemMix(4, 'Suco', '5.00', '10.00', '20'),
        new ItemMix(5, 'Brownie', '7.00', '9.00', '10'),
    ])->linhas;
}

it('classifica a curva ABC pela margem total acumulada', function () {
    $abc = CalculadoraCardapio::abc(mixCardapio());

    // 741 (41,6%) · 600 (75,3%) · 320 (93,3%) · 100 (98,9%) · 20 (100%)
    expect(array_map(fn ($l) => $l->nome, $abc))->toBe(['Café', 'Pão de queijo', 'Bolo', 'Suco', 'Brownie'])
        ->and(array_map(fn ($l) => $l->classe, $abc))->toBe(['A', 'A', 'B', 'C', 'C'])
        ->and((string) $abc[1]->acumulada->toScale(4, RoundingMode::HalfUp))->toBe('0.7529')
        ->and((string) $abc[0]->participacao->toScale(4, RoundingMode::HalfUp))->toBe('0.4161');
});

it('põe na classe C quem dá margem negativa ou zero', function () {
    $linhas = CalculadoraCmvGeral::doMix([
        new ItemMix(1, 'Café', '0.78', '3.25', '100'),
        new ItemMix(2, 'Prejuízo', '5.00', '4.00', '10'),
    ])->linhas;

    $abc = CalculadoraCardapio::abc($linhas);

    expect($abc[0]->classe)->toBe('A')
        ->and($abc[1]->nome)->toBe('Prejuízo')
        ->and($abc[1]->classe)->toBe('C')
        ->and(CalculadoraCardapio::abc([]))->toBe([]);
});

it('monta a matriz de engenharia de cardápio (popularidade × margem)', function () {
    $m = CalculadoraCardapio::matriz(mixCardapio());
    $por = collect($m->itens)->keyBy('nome');

    // limite de popularidade = 70% × 1/5 = 14%; margem média = 1.781 ÷ 520 = 3,425
    expect((string) $m->limitePopularidade)->toBe('0.1400000000')
        ->and((string) $m->margemMedia->toScale(4, RoundingMode::HalfUp))->toBe('3.4250')
        ->and($por['Café']->classificacao)->toBe(ClassificacaoCardapio::BurroDeCarga)
        ->and($por['Pão de queijo']->classificacao)->toBe(ClassificacaoCardapio::Estrela)
        ->and($por['Bolo']->classificacao)->toBe(ClassificacaoCardapio::QuebraCabeca)
        ->and($por['Suco']->classificacao)->toBe(ClassificacaoCardapio::QuebraCabeca)
        ->and($por['Brownie']->classificacao)->toBe(ClassificacaoCardapio::Abacaxi)
        ->and((string) $por['Bolo']->margemUnitaria)->toBe('8.000000');
});

it('não quebra a matriz sem vendas', function () {
    $m = CalculadoraCardapio::matriz([]);

    expect($m->itens)->toBe([])
        ->and($m->margemMedia)->toBeNull();
});

it('sugere a produção pela média do mesmo dia da semana + margem − reaproveitável', function () {
    // vendeu 20, 24, 18, 22 nas últimas 4 terças → média 21; +10% = 23,1; − 3 reaproveitáveis = 20,1 → 21
    $s = SugestorProducao::sugerir(['20', '24', '18', '22'], '0.10', '3');

    expect((string) $s->media)->toBe('21.0000000000')
        ->and($s->dias)->toBe(4)
        ->and($s->quantidade)->toBe(21)
        ->and(SugestorProducao::sugerir(['2'], '0.10', '10')->quantidade)->toBe(0)
        ->and(SugestorProducao::sugerir([], '0.10')->quantidade)->toBeNull();
});

it('usa as 4 datas anteriores do mesmo dia da semana como referência', function () {
    $datas = SugestorProducao::datasReferencia(new DateTimeImmutable('2026-11-10'));

    expect(array_map(fn ($d) => $d->format('Y-m-d'), $datas))->toBe(['2026-11-03', '2026-10-27', '2026-10-20', '2026-10-13']);
});
