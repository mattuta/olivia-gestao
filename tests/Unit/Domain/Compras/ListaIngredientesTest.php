<?php

use App\Domain\Compras\ListaIngredientes;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;

function insumosLista(): array
{
    return [
        1 => new DadosInsumoCusto(1, 'Café', Unidade::G, null),
        2 => new DadosInsumoCusto(2, 'Copo', Unidade::Un, null),
        3 => new DadosInsumoCusto(3, 'Manteiga', Unidade::G, null),
        4 => new DadosInsumoCusto(4, 'Farinha', Unidade::G, null),
        5 => new DadosInsumoCusto(5, 'Flor de sal', Unidade::G, null),
    ];
}

function produtoLista(int $id, string $nome, array $componentes): DadosProduto
{
    return new DadosProduto($id, $nome, '1', '10.00', '0.30', $componentes);
}

function linhaLista(TipoItem $tipo, int $id, string $quantidade, Unidade $unidade): DadosComponente
{
    return new DadosComponente($tipo, $id, $quantidade, $unidade, '1');
}

it('lista os insumos das fichas, descendo pelas preparações em cascata', function () {
    // Cookie: massa (preparação com outra preparação dentro) + flor de sal direto
    $preparacoes = [
        10 => new DadosPreparacao(10, 'Manteiga noisette', '200', Unidade::G, [linhaLista(TipoItem::Insumo, 3, '230', Unidade::G)]),
        11 => new DadosPreparacao(11, 'Massa de cookie', '1140', Unidade::G, [
            linhaLista(TipoItem::Preparacao, 10, '200', Unidade::G),
            linhaLista(TipoItem::Insumo, 4, '300', Unidade::G),
        ]),
    ];

    $lista = ListaIngredientes::dasFichas([
        produtoLista(1, 'Cookie', [linhaLista(TipoItem::Preparacao, 11, '95', Unidade::G), linhaLista(TipoItem::Insumo, 5, '0.5', Unidade::G)]),
    ], $preparacoes, insumosLista());

    expect(array_keys($lista->usos))->toEqualCanonicalizing([3, 4, 5])
        ->and($lista->usos[3])->toBe(['Cookie'])
        ->and($lista->erros)->toBe([]);
});

it('junta os produtos que usam o mesmo insumo, sem repetir e em ordem alfabética', function () {
    $lista = ListaIngredientes::dasFichas([
        produtoLista(1, 'Espresso', [linhaLista(TipoItem::Insumo, 1, '9', Unidade::G), linhaLista(TipoItem::Insumo, 2, '1', Unidade::Un)]),
        produtoLista(2, 'Café coado', [linhaLista(TipoItem::Insumo, 1, '7.5', Unidade::G), linhaLista(TipoItem::Insumo, 1, '1', Unidade::G)]),
    ], [], insumosLista());

    expect($lista->usos[1])->toBe(['Café coado', 'Espresso'])
        ->and($lista->usos[2])->toBe(['Espresso'])
        ->and($lista->usos)->not->toHaveKey(3);
});

it('não quebra com ficha inválida: avisa e segue com as outras', function () {
    // Preparação que contém a si mesma (ciclo)
    $preparacoes = [20 => new DadosPreparacao(20, 'Calda', '100', Unidade::G, [linhaLista(TipoItem::Preparacao, 20, '10', Unidade::G)])];

    $lista = ListaIngredientes::dasFichas([
        produtoLista(1, 'Bolo', [linhaLista(TipoItem::Preparacao, 20, '50', Unidade::G)]),
        produtoLista(2, 'Espresso', [linhaLista(TipoItem::Insumo, 1, '9', Unidade::G)]),
    ], $preparacoes, insumosLista());

    expect($lista->usos)->toBe([1 => ['Espresso']])
        ->and($lista->erros)->toHaveCount(1)
        ->and($lista->erros[0])->toStartWith('Bolo: ');
});
