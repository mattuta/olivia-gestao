<?php

use App\Domain\Cardapio\ItemPlanejado;
use App\Domain\Cardapio\PlanejadorCardapio;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\StatusCmv;

function cafePlanejado(?string $preco): ItemPlanejado
{
    return new ItemPlanejado(1, 'Café coado 100 ml', '100 ml', '0.775850', '3.25', $preco, '0.25');
}

it('calcula o produto com o preço planejado (caso 10.1)', function () {
    $sobe = PlanejadorCardapio::linha(cafePlanejado('3.50'));
    $desce = PlanejadorCardapio::linha(cafePlanejado('2.90'));
    $mantem = PlanejadorCardapio::linha(cafePlanejado(null));

    expect((string) $sobe->cmvPercentual)->toBe('0.2216714286')
        ->and($sobe->status)->toBe(StatusCmv::Ok)
        ->and((string) $sobe->margemContribuicao)->toBe('2.724150')
        ->and((string) $sobe->precoSugerido)->toBe('3.103400')
        ->and($sobe->mudaPreco)->toBeTrue()
        ->and((string) $desce->cmvPercentual)->toBe('0.2675344828')
        ->and($desce->status)->toBe(StatusCmv::AcimaDoAlvo)
        ->and((string) $mantem->preco)->toBe('3.25')
        ->and($mantem->mudaPreco)->toBeFalse()
        ->and(PlanejadorCardapio::linha(cafePlanejado('3.25'))->mudaPreco)->toBeFalse()
        ->and((string) PlanejadorCardapio::linha(cafePlanejado(null), '0.03')->margemContribuicao)->toBe('2.376650');
});

it('resume as seções e compara com o cardápio atual (caso 10.2)', function () {
    $resultado = PlanejadorCardapio::calcular(
        [
            'Bebidas quentes' => [
                cafePlanejado('3.50'),
                new ItemPlanejado(2, 'Cappuccino', null, '1.20', null, '6.00', '0.25', ativoHoje: false),
            ],
            'Salgados' => [new ItemPlanejado(3, 'Pão de queijo', null, '0.90', '5.00', null, '0.30')],
        ],
        [1 => 'Café coado 100 ml', 3 => 'Pão de queijo', 4 => 'Bolo de laranja'],
        ['0.2387', '0.1800', '0.3000'],
    );

    [$bebidas, $salgados] = $resultado->secoes;

    expect((string) $bebidas->cmvMedio)->toBe('0.2108357143')
        ->and((string) $bebidas->precoMinimo)->toBe('3.50')
        ->and((string) $bebidas->precoMaximo)->toBe('6.00')
        ->and((string) $salgados->cmvMedio)->toBe('0.1800000000')
        ->and((string) $resultado->cmvMedio)->toBe('0.2005571429')
        ->and((string) $resultado->cmvMedioAtual)->toBe('0.2395666667')
        ->and($resultado->saem)->toBe([4 => 'Bolo de laranja'])
        ->and(array_map(fn ($l) => $l->item->nome, $resultado->entram()))->toBe(['Cappuccino'])
        ->and(array_map(fn ($l) => $l->item->nome, $resultado->precosAlterados()))->toBe(['Café coado 100 ml', 'Cappuccino'])
        ->and($resultado->acimaDoAlvo())->toBe(0);
});

it('bloqueia produto repetido e trata produto sem preço (caso 10.3)', function () {
    expect(fn () => PlanejadorCardapio::calcular(['A' => [cafePlanejado(null)], 'B' => [cafePlanejado('4.00')]], [], []))
        ->toThrow(CalculoInvalido::class, 'aparece mais de uma vez');

    $resultado = PlanejadorCardapio::calcular(['Doces' => [new ItemPlanejado(5, 'Brigadeiro', null, '0.80', null, null, '0.30')]], [], []);
    $linha = $resultado->secoes[0]->linhas[0];

    expect($linha->status)->toBe(StatusCmv::SemPreco)
        ->and($linha->cmvPercentual)->toBeNull()
        ->and($linha->margemContribuicao)->toBeNull()
        ->and($resultado->cmvMedio)->toBeNull()
        ->and($resultado->cmvMedioAtual)->toBeNull()
        ->and($resultado->semPreco())->toBe(1)
        ->and($resultado->secoes[0]->precoMinimo)->toBeNull();
});
