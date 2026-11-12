<?php

use App\Support\Formato;
use Brick\Math\BigDecimal;

it('formata moeda com vírgula decimal e ponto de milhar', function (string $valor, string $esperado) {
    expect(Formato::moeda($valor))->toBe($esperado);
})->with([
    ['0', 'R$ 0,00'],
    ['1234.5', 'R$ 1.234,50'],
    ['1234567.891', 'R$ 1.234.567,89'],
    ['65.97', 'R$ 65,97'],
    ['-12.3', '-R$ 12,30'],
]);

it('arredonda moeda com HALF_UP só na exibição', function () {
    expect(Formato::moeda('0.125'))->toBe('R$ 0,13')
        ->and(Formato::moeda('0.0032985'))->toBe('R$ 0,00')
        ->and(Formato::moeda('6.597'))->toBe('R$ 6,60');
});

it('formata custo unitário com mais casas', function () {
    expect(Formato::moeda('0.0032985', 6))->toBe('R$ 0,003299')
        ->and(Formato::moeda('0.04398', 6))->toBe('R$ 0,043980');
});

it('formata fração como percentual com 1 casa', function (string $fracao, string $esperado) {
    expect(Formato::percentual($fracao))->toBe($esperado);
})->with([
    ['0.25', '25,0%'],
    ['0.2500', '25,0%'],
    ['0.31234', '31,2%'],
    ['0.00125', '0,1%'],
    ['1.5', '150,0%'],
]);

it('formata números com vírgula decimal', function () {
    expect(Formato::numero('1500', 3))->toBe('1.500,000')
        ->and(Formato::numero('0.5'))->toBe('0,50');
});

it('aceita BigDecimal', function () {
    expect(Formato::moeda(BigDecimal::of('10')))->toBe('R$ 10,00');
});

it('formata quantidade sem zeros à direita', function (string $valor, string $esperado) {
    expect(Formato::quantidade($valor))->toBe($esperado);
})->with([
    ['400.000', '400'],
    ['1000.000', '1.000'],
    ['1.500', '1,5'],
    ['0.125', '0,125'],
    ['0', '0'],
]);
