<?php

use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;

function insumosFicha(): array
{
    return [
        1 => new DadosInsumoCusto(1, 'Café Estrada Real', Unidade::G, '0.043980'),
        2 => new DadosInsumoCusto(2, 'Fruta', Unidade::G, '0.010000'),
        3 => new DadosInsumoCusto(3, 'Palito', Unidade::Un, null),
        4 => new DadosInsumoCusto(4, 'Leite', Unidade::Ml, '0.005000'),
    ];
}

function cafeCoado(): DadosPreparacao
{
    return new DadosPreparacao(10, 'Café coado (lote)', '2', Unidade::L, [
        new DadosComponente(TipoItem::Insumo, 1, '150', Unidade::G),
    ]);
}

function preparacoes(DadosPreparacao ...$preparacoes): array
{
    return collect($preparacoes)->keyBy('id')->all();
}

it('calcula o lote de café coado (caso 2.1)', function () {
    $resultado = CalculadoraFicha::calcularPreparacao(10, preparacoes(cafeCoado()), insumosFicha());

    expect((string) $resultado->custoLote)->toBe('6.597000')
        ->and($resultado->custoUnitarioBase()->isEqualTo('0.0032985'))->toBeTrue()
        ->and($resultado->unidadeBase)->toBe(Unidade::Ml)
        ->and((string) $resultado->rendimentoBase)->toBe('2000')
        ->and($resultado->incompleto)->toBeFalse();
});

it('custa a porção de uma preparação sem arredondar o custo por ml antes (base do caso 3.1)', function () {
    $resultado = CalculadoraFicha::calcularPreparacao(10, preparacoes(cafeCoado()), insumosFicha());

    expect((string) $resultado->custoDe('100'))->toBe('0.329850');
});

it('aplica o fator de correção (caso 2.3)', function () {
    $prep = new DadosPreparacao(20, 'Salada', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Insumo, 2, '100', Unidade::G, '1.25'),
    ]);

    $resultado = CalculadoraFicha::calcularPreparacao(20, preparacoes($prep), insumosFicha());

    expect((string) $resultado->linhas[0]->custoLinha)->toBe('1.250000')
        ->and((string) $resultado->linhas[0]->qtdBruta)->toBe('125.00');
});

it('converte kg para g nos componentes', function () {
    $prep = new DadosPreparacao(20, 'Lote', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Insumo, 1, '0.15', Unidade::Kg),
    ]);

    expect((string) CalculadoraFicha::calcularPreparacao(20, preparacoes($prep), insumosFicha())->custoLote)->toBe('6.597000');
});

it('bloqueia componente em ml num insumo em g (caso 2.4)', function () {
    $prep = new DadosPreparacao(20, 'Errada', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Insumo, 1, '100', Unidade::Ml),
    ]);

    CalculadoraFicha::calcularPreparacao(20, preparacoes($prep), insumosFicha());
})->throws(CalculoInvalido::class, 'unidade incompatível');

it('bloqueia unidade incompatível com o rendimento da sub-receita', function () {
    $prep = new DadosPreparacao(20, 'Errada', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Preparacao, 10, '100', Unidade::G),
    ]);

    CalculadoraFicha::calcularPreparacao(20, preparacoes(cafeCoado(), $prep), insumosFicha());
})->throws(CalculoInvalido::class, 'unidade incompatível');

it('detecta ciclo de sub-receitas (caso 2.2)', function () {
    $a = new DadosPreparacao(1, 'A', '1', Unidade::Un, [new DadosComponente(TipoItem::Preparacao, 2, '1', Unidade::Un)]);
    $b = new DadosPreparacao(2, 'B', '1', Unidade::Un, [new DadosComponente(TipoItem::Preparacao, 1, '1', Unidade::Un)]);

    CalculadoraFicha::calcularPreparacao(1, preparacoes($a, $b), insumosFicha());
})->throws(CalculoInvalido::class, 'ciclo de sub-receitas');

it('detecta preparação que usa a si mesma', function () {
    $a = new DadosPreparacao(1, 'A', '1', Unidade::Un, [new DadosComponente(TipoItem::Preparacao, 1, '1', Unidade::Un)]);

    CalculadoraFicha::calcularPreparacao(1, preparacoes($a), insumosFicha());
})->throws(CalculoInvalido::class, 'ciclo de sub-receitas');

it('calcula sub-receita dentro de sub-receita', function () {
    // Calda: 500 ml de leite → rende 400 ml (R$ 2,50 / 400 ml)
    $calda = new DadosPreparacao(2, 'Calda', '400', Unidade::Ml, [
        new DadosComponente(TipoItem::Insumo, 4, '500', Unidade::Ml),
    ]);
    // Bolo: 200 ml de calda + 1 kg de fruta → rende 12 fatias
    $bolo = new DadosPreparacao(3, 'Bolo', '12', Unidade::Un, [
        new DadosComponente(TipoItem::Preparacao, 2, '200', Unidade::Ml),
        new DadosComponente(TipoItem::Insumo, 2, '1', Unidade::Kg),
    ]);
    // Torta usa o bolo, que usa a calda
    $torta = new DadosPreparacao(4, 'Torta', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Preparacao, 3, '3', Unidade::Un),
    ]);

    $resultado = CalculadoraFicha::calcularPreparacao(4, preparacoes($calda, $bolo, $torta), insumosFicha());

    // bolo = 1,25 + 10,00 = 11,25 → 3 fatias = 2,8125
    expect((string) $resultado->custoLote)->toBe('2.812500');
});

it('propaga custo incompleto das sub-receitas, entrando como R$ 0', function () {
    $kit = new DadosPreparacao(5, 'Kit', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Insumo, 3, '2', Unidade::Un),
        new DadosComponente(TipoItem::Insumo, 1, '10', Unidade::G),
    ]);
    $combo = new DadosPreparacao(6, 'Combo', '1', Unidade::Un, [
        new DadosComponente(TipoItem::Preparacao, 5, '1', Unidade::Un),
    ]);

    $kitCalculado = CalculadoraFicha::calcularPreparacao(5, preparacoes($kit, $combo), insumosFicha());
    $comboCalculado = CalculadoraFicha::calcularPreparacao(6, preparacoes($kit, $combo), insumosFicha());

    expect($kitCalculado->incompleto)->toBeTrue()
        ->and($kitCalculado->linhas[0]->custoLinha->isZero())->toBeTrue()
        ->and((string) $kitCalculado->custoLote)->toBe('0.439800')
        ->and($kitCalculado->itensSemCusto)->toBe(['Palito'])
        ->and($comboCalculado->incompleto)->toBeTrue()
        ->and($comboCalculado->itensSemCusto)->toBe(['Palito']);
});

it('bloqueia rendimento zero', function () {
    $prep = new DadosPreparacao(20, 'Sem rendimento', '0', Unidade::L, []);

    CalculadoraFicha::calcularPreparacao(20, preparacoes($prep), insumosFicha());
})->throws(CalculoInvalido::class, 'rendimento');

it('bloqueia quantidade zero e fator de correção menor que 1', function (DadosComponente $componente) {
    $prep = new DadosPreparacao(20, 'Lote', '1', Unidade::Un, [$componente]);

    CalculadoraFicha::calcularPreparacao(20, preparacoes($prep), insumosFicha());
})->with([
    'quantidade zero' => fn () => new DadosComponente(TipoItem::Insumo, 1, '0', Unidade::G),
    'FC 0,9' => fn () => new DadosComponente(TipoItem::Insumo, 1, '10', Unidade::G, '0.9'),
])->throws(CalculoInvalido::class);

it('preparação vazia tem custo zero', function () {
    $prep = new DadosPreparacao(20, 'Vazia', '1', Unidade::Un, []);

    expect(CalculadoraFicha::calcularPreparacao(20, preparacoes($prep), insumosFicha())->custoLote->isZero())->toBeTrue();
});
