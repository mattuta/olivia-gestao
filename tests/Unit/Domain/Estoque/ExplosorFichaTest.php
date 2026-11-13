<?php

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use App\Domain\Estoque\CalculadoraCmvReal;
use App\Domain\Estoque\DadosConsumoInsumo;
use App\Domain\Estoque\ExplosorFicha;

function insumosExplosor(): array
{
    return [
        1 => new DadosInsumoCusto(1, 'Café', Unidade::G, null),
        2 => new DadosInsumoCusto(2, 'Açúcar sachê', Unidade::Un, null),
        3 => new DadosInsumoCusto(3, 'Copo', Unidade::Un, null),
        4 => new DadosInsumoCusto(4, 'Farinha', Unidade::G, null),
        5 => new DadosInsumoCusto(5, 'Laranja', Unidade::G, null),
        6 => new DadosInsumoCusto(6, 'Açúcar refinado', Unidade::G, null),
    ];
}

function produtoExplosor(array $componentes, string $rendimento = '1'): DadosProduto
{
    return new DadosProduto(10, 'Produto', $rendimento, '10.00', '0.30', $componentes);
}

function componente(TipoItem $tipo, int $id, string $quantidade, Unidade $unidade, string $fc = '1'): DadosComponente
{
    return new DadosComponente($tipo, $id, $quantidade, $unidade, $fc);
}

it('explode o café coado 100 ml até os insumos (caso 8.7)', function () {
    // Lote: 150 g de café rende 2 l → 100 ml usam 1/20 do lote = 7,5 g
    $preparacoes = [100 => new DadosPreparacao(100, 'Café coado (lote)', '2', Unidade::L, [componente(TipoItem::Insumo, 1, '150', Unidade::G)])];

    $consumo = ExplosorFicha::porUnidade(produtoExplosor([
        componente(TipoItem::Preparacao, 100, '100', Unidade::Ml),
        componente(TipoItem::Insumo, 2, '1', Unidade::Un),
        componente(TipoItem::Insumo, 3, '1', Unidade::Un),
    ]), $preparacoes, insumosExplosor());

    expect(array_map('strval', $consumo))->toBe([1 => '7.5', 2 => '1', 3 => '1']);
});

it('aplica fator de correção, kg→g e rendimento do produto sem acumular arredondamento', function () {
    // Assadeira = 12 fatias: 600 g de farinha + 1 kg de laranja com FC 1,25
    $consumo = ExplosorFicha::porUnidade(produtoExplosor([
        componente(TipoItem::Insumo, 4, '600', Unidade::G),
        componente(TipoItem::Insumo, 5, '1', Unidade::Kg, '1.25'),
    ], '12'), [], insumosExplosor());

    expect((string) $consumo[4])->toBe('50')
        ->and((string) $consumo[5])->toBe('104.1666666667');
});

it('desce por sub-preparações em cascata e soma o mesmo insumo', function () {
    // Calda: 500 g de açúcar rende 400 g. Massa: 600 g de farinha + 200 g de calda rende 1 kg.
    // Fatia: 100 g de massa + 10 g de açúcar por cima → farinha 60 g; açúcar 0,1 × 200 ÷ 400 × 500 + 10 = 35 g
    $preparacoes = [
        100 => new DadosPreparacao(100, 'Calda', '400', Unidade::G, [componente(TipoItem::Insumo, 6, '500', Unidade::G)]),
        101 => new DadosPreparacao(101, 'Massa', '1', Unidade::Kg, [
            componente(TipoItem::Insumo, 4, '600', Unidade::G),
            componente(TipoItem::Preparacao, 100, '200', Unidade::G),
        ]),
    ];

    $consumo = ExplosorFicha::porUnidade(produtoExplosor([
        componente(TipoItem::Preparacao, 101, '100', Unidade::G),
        componente(TipoItem::Insumo, 6, '10', Unidade::G),
    ]), $preparacoes, insumosExplosor());

    expect((string) $consumo[4])->toBe('60')
        ->and((string) $consumo[6])->toBe('35');
});

it('bloqueia ciclo de sub-receitas e rendimento zero', function () {
    $ciclo = [
        100 => new DadosPreparacao(100, 'A', '1', Unidade::Kg, [componente(TipoItem::Preparacao, 101, '1', Unidade::G)]),
        101 => new DadosPreparacao(101, 'B', '1', Unidade::Kg, [componente(TipoItem::Preparacao, 100, '1', Unidade::G)]),
    ];

    expect(fn () => ExplosorFicha::porUnidade(produtoExplosor([componente(TipoItem::Preparacao, 100, '1', Unidade::G)]), $ciclo, insumosExplosor()))
        ->toThrow(CalculoInvalido::class)
        ->and(fn () => ExplosorFicha::porUnidade(produtoExplosor([], '0'), [], insumosExplosor()))
        ->toThrow(CalculoInvalido::class);
});

it('compara o consumo real de cada insumo com o esperado pelas fichas (caso 8.9)', function () {
    // Café: 1000 g + 1500 comprados − 700 = 1800 g reais; fichas esperavam 1500 g → desvio 300 g × 0,04398 = 13,194
    $resultado = CalculadoraCmvReal::calcular([
        new DadosConsumoInsumo(1, 'Café', 'g', '1000', '43.98', '1500', '65.97', '700', '30.786', esperadoQuantidade: '1500', custoReferencia: '0.043980'),
        new DadosConsumoInsumo(2, 'Copo', 'un', '100', '29.45', '0', '0', '0', '0', esperadoQuantidade: '100', custoReferencia: '0.294500'),
    ], '400');

    expect((string) $resultado->linhas[0]->desvioQuantidade)->toBe('300')
        ->and((string) $resultado->linhas[0]->desvioValor)->toBe('13.194000')
        ->and((string) $resultado->linhas[1]->desvioValor)->toBe('0.000000')
        ->and((string) $resultado->esperadoValor)->toBe('95.420000')
        ->and((string) $resultado->desvioValor)->toBe('13.194000')
        ->and($resultado->porDesvio()[0]->dados->nome)->toBe('Café');
});

it('sem baixa teórica não há desvio', function () {
    $resultado = CalculadoraCmvReal::calcular([new DadosConsumoInsumo(1, 'Café', 'g', '1000', '43.98', '0', '0', '700', '30.786')], '400');

    expect($resultado->linhas[0]->desvioQuantidade)->toBeNull()
        ->and($resultado->esperadoValor)->toBeNull()
        ->and($resultado->porDesvio())->toBe([]);
});

it('só calcula desvio de insumo contado nos dois inventários', function () {
    $resultado = CalculadoraCmvReal::calcular([
        new DadosConsumoInsumo(1, 'Café', 'g', '1000', '43.98', '0', '0', '800', '35.184', esperadoQuantidade: '165', custoReferencia: '0.043980'),
        new DadosConsumoInsumo(2, 'Guardanapo', 'un', '0', '0', '0', '0', '0', '0', contadoNoInicial: false, contadoNoFinal: false, esperadoQuantidade: '22', custoReferencia: '0.052000'),
    ], '65');

    // Café: real 200 g × esperado 165 g → +35 g × 0,04398 = 1,5393
    expect(array_map(fn ($l) => $l->dados->nome, $resultado->porDesvio()))->toBe(['Café'])
        ->and((string) $resultado->desvioValor)->toBe('1.539300')
        ->and((string) $resultado->esperadoValor)->toBe('7.256700');
});
