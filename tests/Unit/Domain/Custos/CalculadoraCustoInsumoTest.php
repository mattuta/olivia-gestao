<?php

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\CompraRegistrada;
use App\Domain\Custos\PoliticaCusto;

it('calcula o custo por unidade base da compra (casos 1.1 a 1.5 e 1.8)', function (
    string $qtdEmbalagens,
    string $conteudoBase,
    string $preco,
    string $quantidadeTotal,
    string $custo,
) {
    $item = CalculadoraCustoInsumo::calcularItem($qtdEmbalagens, $conteudoBase, $preco);

    expect($item->quantidadeTotalBase->isEqualTo($quantidadeTotal))->toBeTrue()
        ->and((string) $item->custoUnitarioBase)->toBe($custo)
        ->and((string) $item->precoTotal)->toBe($preco);
})->with([
    '1.1 café' => ['3', '500', '65.97', '1500', '0.043980'],
    '1.2 açúcar' => ['2', '400', '39.60', '800', '0.049500'],
    '1.3 copo' => ['1', '1000', '294.50', '1000', '0.294500'],
    '1.4 guardanapo' => ['5', '50', '13.00', '250', '0.052000'],
    '1.5 polvilho' => ['4', '1000', '24.36', '4000', '0.006090'],
    '1.8 fardo' => ['1', '500', '55.00', '500', '0.110000'],
]);

it('guarda a cópia do conteúdo da embalagem no item', function () {
    $item = CalculadoraCustoInsumo::calcularItem('2', '400.000', '39.60');

    expect($item->conteudoBaseSnapshot->isEqualTo('400'))->toBeTrue();
});

it('converte preço por embalagem em preço total (caso 1.9)', function () {
    $item = CalculadoraCustoInsumo::calcularItem('2', '400', '19.80', precoPorEmbalagem: true);

    expect((string) $item->precoTotal)->toBe('39.60')
        ->and((string) $item->custoUnitarioBase)->toBe('0.049500');
});

it('converte preço para total sem calcular o item', function () {
    expect((string) CalculadoraCustoInsumo::precoTotal('2', '19.80', true))->toBe('39.60')
        ->and((string) CalculadoraCustoInsumo::precoTotal('3', '0.333', true))->toBe('1.00')
        ->and((string) CalculadoraCustoInsumo::precoTotal('2', '39.6', false))->toBe('39.60');
});

it('bloqueia quantidade zero sem dividir por zero (caso 1.7)', function (string $quantidade) {
    CalculadoraCustoInsumo::calcularItem($quantidade, '400', '39.60');
})->with(['0', '0.000', '-1'])->throws(CalculoInvalido::class, 'quantidade');

it('bloqueia embalagem sem conteúdo (caso 1.11)', function (?string $conteudo) {
    CalculadoraCustoInsumo::calcularItem('1', $conteudo, '17.40');
})->with([null, '0'])->throws(CalculoInvalido::class, 'embalagem sem conteúdo');

it('bloqueia preço negativo', function () {
    CalculadoraCustoInsumo::calcularItem('1', '500', '-1');
})->throws(CalculoInvalido::class, 'preço');

it('insumo sem compra tem custo 0 e fica incompleto (caso 1.6)', function () {
    $custo = CalculadoraCustoInsumo::custoVigente([]);

    expect($custo->custoUnitarioBase->isZero())->toBeTrue()
        ->and($custo->incompleto)->toBeTrue();
});

it('usa a compra mais recente pela data (política última compra)', function () {
    $custo = CalculadoraCustoInsumo::custoVigente([
        new CompraRegistrada(compraId: 2, data: '2026-11-01', precoTotal: '30.00', quantidadeTotalBase: '500'),
        new CompraRegistrada(compraId: 1, data: '2026-10-01', precoTotal: '65.97', quantidadeTotalBase: '1500'),
    ]);

    expect((string) $custo->custoUnitarioBase)->toBe('0.060000')
        ->and($custo->incompleto)->toBeFalse();
});

it('desempata compras do mesmo dia pelo maior id', function () {
    $custo = CalculadoraCustoInsumo::custoVigente([
        new CompraRegistrada(5, '2026-11-01', '65.97', '1500'),
        new CompraRegistrada(7, '2026-11-01', '30.00', '500'),
    ]);

    expect((string) $custo->custoUnitarioBase)->toBe('0.060000');
});

it('agrega itens do mesmo insumo na mesma compra', function () {
    $custo = CalculadoraCustoInsumo::custoVigente([
        new CompraRegistrada(1, '2026-11-01', '65.97', '1500'),
        new CompraRegistrada(1, '2026-11-01', '30.00', '500'),
    ]);

    // (65,97 + 30,00) ÷ 2000 g
    expect((string) $custo->custoUnitarioBase)->toBe('0.047985');
});

it('ainda não implementa média ponderada (fase do estoque)', function () {
    CalculadoraCustoInsumo::custoVigente([], PoliticaCusto::MediaPonderada);
})->throws(LogicException::class);
