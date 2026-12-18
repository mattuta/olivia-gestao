<?php

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\CustoInsumo;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use Brick\Math\BigDecimal;

it('custo projetado = preço da embalagem ÷ conteúdo (caso 22.1)', function () {
    expect((string) CalculadoraCustoInsumo::custoProjetado('21.43', '500'))->toBe('0.042860')
        ->and((string) CalculadoraCustoInsumo::custoProjetado('10', '3'))->toBe('3.333333');

    expect(fn () => CalculadoraCustoInsumo::custoProjetado('10', null))->toThrow(CalculoInvalido::class)
        ->and(fn () => CalculadoraCustoInsumo::custoProjetado('-1', '500'))->toThrow(CalculoInvalido::class);
});

it('a projeção só entra sem compra (caso 22.1)', function () {
    $projetado = CalculadoraCustoInsumo::comProjecao(CustoInsumo::incompleto(), '0.042860');
    expect((string) $projetado->custoUnitarioBase)->toBe('0.042860')
        ->and($projetado->incompleto)->toBeFalse()
        ->and($projetado->projetado)->toBeTrue();

    $comprado = new CustoInsumo(BigDecimal::of('0.050000'), false);
    expect(CalculadoraCustoInsumo::comProjecao($comprado, '0.042860'))->toBe($comprado)
        ->and(CalculadoraCustoInsumo::comProjecao(CustoInsumo::incompleto(), null)->incompleto)->toBeTrue();
});

it('a ficha lista os insumos projetados, inclusive dentro da sub-receita (caso 22.1)', function () {
    $insumos = [
        1 => new DadosInsumoCusto(1, 'Farinha', Unidade::G, '0.003558'),
        2 => new DadosInsumoCusto(2, 'Fermento seco', Unidade::G, '0.042860', projetado: true),
        3 => new DadosInsumoCusto(3, 'Palito', Unidade::Un, null),
    ];
    $massa = new DadosPreparacao(10, 'Massa', '1', Unidade::Kg, [
        new DadosComponente(TipoItem::Insumo, 1, '1000', Unidade::G),
        new DadosComponente(TipoItem::Insumo, 2, '14', Unidade::G),
    ]);

    $preparacao = CalculadoraFicha::calcularPreparacao(10, [10 => $massa], $insumos);
    expect($preparacao->itensProjetados)->toBe(['Fermento seco'])
        ->and($preparacao->incompleto)->toBeFalse()
        // 14 × 0,04286 = 0,60004
        ->and((string) $preparacao->linhas[1]->custoLinha)->toBe('0.600040')
        ->and($preparacao->linhas[1]->projetado)->toBeTrue()
        ->and($preparacao->linhas[0]->projetado)->toBeFalse();

    $produto = CalculadoraFicha::calcularProduto(new DadosProduto(20, 'Pão', '1', '10', '0.3', [
        new DadosComponente(TipoItem::Preparacao, 10, '100', Unidade::G),
        new DadosComponente(TipoItem::Insumo, 3, '1', Unidade::Un),
    ]), [10 => $massa], $insumos);

    expect($produto->itensProjetados)->toBe(['Fermento seco'])
        ->and($produto->linhas[0]->projetado)->toBeTrue()
        ->and($produto->itensSemCusto)->toBe(['Palito']);
});
