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

function ideiaPlanejada(string $nome, ?string $custo, ?string $preco, ?string $quantidade = null): ItemPlanejado
{
    return new ItemPlanejado('ideia:'.$nome, $nome, null, $custo, null, $preco, '0.30', quantidadeDia: $quantidade, ideia: true);
}

it('calcula a ideia pelo custo estimado e deixa a sem custo fora (caso 14.1)', function () {
    $resultado = PlanejadorCardapio::calcular(
        ['Doces' => [cafePlanejado('3.50'), ideiaPlanejada('Torta de limão', '2.40', '9.00'), ideiaPlanejada('Chá gelado', null, '7.00')]],
        [1 => 'Café coado 100 ml'],
        [],
    );

    [, $torta, $cha] = $resultado->secoes[0]->linhas;

    expect((string) $torta->cmvPercentual)->toBe('0.2666666667')
        ->and($torta->status)->toBe(StatusCmv::Ok)
        ->and((string) $torta->precoSugerido)->toBe('8.000000')
        ->and((string) $torta->margemContribuicao)->toBe('6.600000')
        ->and($torta->mudaPreco)->toBeFalse()
        ->and($torta->entra())->toBeFalse()
        ->and($cha->custoADefinir())->toBeTrue()
        ->and($cha->status)->toBeNull()
        ->and($cha->cmvPercentual)->toBeNull()
        ->and($cha->margemContribuicao)->toBeNull()
        ->and((string) $cha->preco)->toBe('7.00')
        ->and((string) $resultado->cmvMedio)->toBe('0.2441690477')
        ->and(array_map(fn ($l) => $l->item->nome, $resultado->ideias()))->toBe(['Torta de limão', 'Chá gelado'])
        ->and(array_map(fn ($l) => $l->item->nome, $resultado->produtos()))->toBe(['Café coado 100 ml'])
        ->and(array_map(fn ($l) => $l->item->nome, $resultado->precosAlterados()))->toBe(['Café coado 100 ml'])
        ->and($resultado->entram())->toBe([])
        ->and($resultado->semPreco())->toBe(0);

    expect(fn () => PlanejadorCardapio::linha(ideiaPlanejada('X', '-1', '5')))->toThrow(CalculoInvalido::class, 'não podem ser negativos');
});

it('calcula o mix estimado do dia, ponderado pelas quantidades (caso 14.2)', function () {
    $resultado = PlanejadorCardapio::calcular(
        [
            'Cafés' => [new ItemPlanejado(1, 'Café coado 100 ml', '100 ml', '0.775850', '3.25', '3.50', '0.25', quantidadeDia: '40')],
            'Salgados' => [
                new ItemPlanejado(3, 'Pão de queijo', null, '0.90', '5.00', null, '0.30', quantidadeDia: '30'),
                ideiaPlanejada('Torta de limão', '2.40', '9.00', '5'),
                ideiaPlanejada('Chá gelado', null, '7.00', '10'),
                new ItemPlanejado(4, 'Bolo', null, '1.00', '6.00', null, '0.30'),
            ],
        ],
        [],
        [],
        variaveisMix: '0.0415',
    );

    $mix = $resultado->mix;

    expect((string) $mix->faturamento)->toBe('335.000000')
        ->and((string) $mix->custo)->toBe('70.034000')
        ->and((string) $mix->cmv)->toBe('0.2090567164')
        ->and((string) $resultado->cmvMedio)->toBe('0.2087511905')
        ->and((string) $mix->margemContribuicao)->toBe('251.063500')
        ->and((string) $mix->mcPercentual)->toBe('0.7494432836')
        ->and((string) $mix->quantidade)->toBe('75')
        ->and($mix->foraDoMix)->toBe(1)
        ->and((string) $resultado->secoes[0]->mix->faturamento)->toBe('140.000000')
        ->and((string) $resultado->secoes[1]->mix->faturamento)->toBe('195.000000')
        ->and($resultado->secoes[1]->mix->foraDoMix)->toBe(1);

    $semMix = PlanejadorCardapio::calcular(['A' => [cafePlanejado(null)]], [], []);

    expect($semMix->mix->vazio())->toBeTrue()
        ->and($semMix->mix->cmv)->toBeNull()
        ->and(PlanejadorCardapio::projetar($semMix->mix, '352.73', 22, '3610'))->toBeNull();
});

it('leva o mix à meta do dia e ao mês (caso 14.3)', function () {
    $resultado = PlanejadorCardapio::calcular(
        ['Tudo' => [
            new ItemPlanejado(1, 'Café coado 100 ml', '100 ml', '0.775850', '3.25', '3.50', '0.25', quantidadeDia: '40'),
            new ItemPlanejado(3, 'Pão de queijo', null, '0.90', '5.00', null, '0.30', quantidadeDia: '30'),
            ideiaPlanejada('Torta de limão', '2.40', '9.00', '5'),
        ]],
        [],
        [],
        variaveisMix: '0.0415',
    );

    $projecao = PlanejadorCardapio::projetar($resultado->mix, '352.73', 22, '3610.00');

    expect((string) $projecao->cobertura)->toBe('0.9497349247')
        ->and((string) $projecao->faturamentoMes)->toBe('7370.000000')
        ->and((string) $projecao->margemMes)->toBe('5523.397000')
        ->and((string) $projecao->resultadoMes)->toBe('1913.397000')
        ->and(PlanejadorCardapio::projetar($resultado->mix, null, 22, '3610')->cobertura)->toBeNull();
});
