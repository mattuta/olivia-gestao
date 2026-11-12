<?php

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\ConversorUnidade;
use App\Domain\Custos\Unidade;

it('converte para a unidade base', function (string $quantidade, Unidade $unidade, string $esperado, Unidade $base) {
    expect((string) ConversorUnidade::paraBase($quantidade, $unidade))->toBe($esperado)
        ->and($unidade->base())->toBe($base);
})->with([
    ['500', Unidade::G, '500', Unidade::G],
    ['1', Unidade::Kg, '1000', Unidade::G],
    ['1.5', Unidade::Kg, '1500.0', Unidade::G],
    ['250', Unidade::Ml, '250', Unidade::Ml],
    ['2', Unidade::L, '2000', Unidade::Ml],
    ['3', Unidade::Un, '3', Unidade::Un],
]);

it('converte checando a unidade base de destino', function () {
    expect((string) ConversorUnidade::paraBase('2', Unidade::L, Unidade::Ml))->toBe('2000');
});

it('bloqueia conversão entre massa e volume sem densidade', function () {
    ConversorUnidade::paraBase('100', Unidade::Ml, Unidade::G);
})->throws(CalculoInvalido::class, 'unidade incompatível');

it('lista as unidades compatíveis com a unidade base', function () {
    expect(Unidade::compativeisCom(Unidade::G))->toBe([Unidade::G, Unidade::Kg])
        ->and(Unidade::compativeisCom(Unidade::Un))->toBe([Unidade::Un]);
});
