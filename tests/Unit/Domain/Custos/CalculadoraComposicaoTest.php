<?php

use App\Domain\Custos\CalculadoraComposicao;
use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosCustoAdicional;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\FatiaComposicao;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;

function insumosComposicao(): array
{
    return [
        1 => new DadosInsumoCusto(1, 'Café', Unidade::G, '0.043980'),
        2 => new DadosInsumoCusto(2, 'Polvilho', Unidade::G, '0.006090'),
        3 => new DadosInsumoCusto(3, 'Queijo', Unidade::G, '0.040000'),
        4 => new DadosInsumoCusto(4, 'Copo', Unidade::Un, '0.294500'),
        5 => new DadosInsumoCusto(5, 'Palito', Unidade::Un, null),
    ];
}

it('divide o custo e a massa de uma preparação com unidade comum', function () {
    $massa = new DadosPreparacao(1, 'Massa', '1.4', Unidade::Kg, [
        new DadosComponente(TipoItem::Insumo, 2, '1', Unidade::Kg),
        new DadosComponente(TipoItem::Insumo, 3, '500', Unidade::G),
    ]);

    $c = CalculadoraComposicao::daPreparacao(CalculadoraFicha::calcularPreparacao(1, [1 => $massa], insumosComposicao()));

    // 1000 g × 0,00609 = 6,09; 500 g × 0,04 = 20,00
    expect($c->unidadeComum)->toBe(Unidade::G)
        ->and((string) $c->quantidadeTotal)->toBe('1500')
        ->and((string) $c->custoTotal)->toBe('26.090000')
        ->and(array_map(fn (FatiaComposicao $f) => (string) $f->fracaoQuantidade, $c->fatias))->toBe(['0.6666666667', '0.3333333333'])
        ->and(array_map(fn (FatiaComposicao $f) => (string) $f->fracaoCusto, $c->fatias))->toBe(['0.2334227673', '0.7665772327']);
});

it('produto com g e un não tem composição por quantidade e inclui custos adicionais do CMV', function () {
    $lote = new DadosPreparacao(10, 'Café coado (lote)', '2', Unidade::L, [
        new DadosComponente(TipoItem::Insumo, 1, '150', Unidade::G),
    ]);
    $produto = new DadosProduto(1, 'Café coado 100 ml', '1', '3.25', '0.25', [
        new DadosComponente(TipoItem::Preparacao, 10, '100', Unidade::Ml),
        new DadosComponente(TipoItem::Insumo, 4, '1', Unidade::Un),
        new DadosComponente(TipoItem::Insumo, 5, '1', Unidade::Un),
    ], $adicionais = [
        new DadosCustoAdicional('Água + energia', '0.05'),
        new DadosCustoAdicional('Fora do CMV', '1.00', false),
    ]);

    $r = CalculadoraFicha::calcularProduto($produto, [10 => $lote], insumosComposicao());
    $c = CalculadoraComposicao::doProduto($r, '1', $adicionais);

    // 0,32985 + 0,2945 + 0 + 0,05 = 0,67435
    expect($c->unidadeComum)->toBeNull()
        ->and($c->quantidadeTotal)->toBeNull()
        ->and((string) $c->custoTotal)->toBe((string) $r->custoUnitario)
        ->and(array_map(fn (FatiaComposicao $f) => $f->nome, $c->fatias))->toBe(['Café coado (lote)', 'Copo', 'Palito', 'Água + energia'])
        ->and((string) $c->fatias[0]->fracaoCusto)->toBe('0.4891376881')
        ->and((string) $c->fatias[2]->fracaoCusto)->toBe('0.0000000000')
        ->and($c->fatias[2]->incompleto)->toBeTrue()
        ->and($c->fatias[3]->componente)->toBeNull()
        ->and($c->fatias[0]->fracaoQuantidade)->toBeNull();
});

it('divide o custo das linhas pelo rendimento do produto', function () {
    $produto = new DadosProduto(1, 'Pão de queijo', '10', '5.00', '0.30', [
        new DadosComponente(TipoItem::Insumo, 3, '500', Unidade::G),
    ], [$agua = new DadosCustoAdicional('Gás', '0.10')]);

    $c = CalculadoraComposicao::doProduto(CalculadoraFicha::calcularProduto($produto, [], insumosComposicao()), '10', [$agua]);

    // 20,00 ÷ 10 = 2,00 por unidade + 0,10
    expect((string) $c->fatias[0]->custo)->toBe('2.000000')
        ->and((string) $c->custoTotal)->toBe('2.100000')
        ->and((string) $c->fatias[1]->fracaoCusto)->toBe('0.0476190476');
});

it('ficha sem custo não tem fração de custo', function () {
    $c = CalculadoraComposicao::calcular([], '1', []);

    expect($c->fatias)->toBe([])
        ->and($c->unidadeComum)->toBeNull()
        ->and($c->custoTotal->isZero())->toBeTrue();
});
