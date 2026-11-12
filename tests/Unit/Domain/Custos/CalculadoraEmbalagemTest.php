<?php

use App\Domain\Custos\CalculadoraEmbalagem;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosEmbalagem;
use App\Domain\Custos\Unidade;

function embalagens(DadosEmbalagem ...$embalagens): array
{
    return collect($embalagens)->keyBy('id')->all();
}

it('calcula conteúdo base de embalagem com unidade base direta', function () {
    $mapa = embalagens(new DadosEmbalagem(1, 'Pacote', '500', Unidade::G));

    expect((string) CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::G))->toBe('500');
});

it('converte kg para g no conteúdo da embalagem (polvilho)', function () {
    $mapa = embalagens(new DadosEmbalagem(1, 'Pacote', '1.000', Unidade::Kg));

    expect(CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::G)->isEqualTo('1000'))->toBeTrue();
});

it('calcula caixa de 400 sachês (caso 1.2)', function () {
    $mapa = embalagens(
        new DadosEmbalagem(1, 'Sachê', '1', Unidade::Un),
        new DadosEmbalagem(2, 'Caixa', '400', filhaId: 1),
    );

    expect((string) CalculadoraEmbalagem::conteudoBase(2, $mapa, Unidade::Un))->toBe('400');
});

it('calcula embalagem aninhada: fardo de 10 pacotes de 50 (caso 1.8)', function () {
    $mapa = embalagens(
        new DadosEmbalagem(1, 'Pacote', '50', Unidade::Un),
        new DadosEmbalagem(2, 'Fardo', '10', filhaId: 1),
    );

    expect((string) CalculadoraEmbalagem::conteudoBase(2, $mapa, Unidade::Un))->toBe('500');
});

it('devolve null para embalagem pendente, sem conteúdo (palito)', function () {
    $mapa = embalagens(
        new DadosEmbalagem(1, 'Pacote', null, Unidade::Un),
        new DadosEmbalagem(2, 'Fardo', '10', filhaId: 1),
    );

    expect(CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::Un))->toBeNull()
        ->and(CalculadoraEmbalagem::conteudoBase(2, $mapa, Unidade::Un))->toBeNull();
});

it('trata quantidade zero como pendente', function () {
    $mapa = embalagens(new DadosEmbalagem(1, 'Pacote', '0', Unidade::Un));

    expect(CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::Un))->toBeNull();
});

it('detecta ciclo de embalagens (caso 1.12)', function () {
    $mapa = embalagens(
        new DadosEmbalagem(1, 'A', '2', filhaId: 2),
        new DadosEmbalagem(2, 'B', '3', filhaId: 1),
    );

    CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::Un);
})->throws(CalculoInvalido::class, 'ciclo de embalagens');

it('detecta embalagem que contém a si mesma', function () {
    $mapa = embalagens(new DadosEmbalagem(1, 'A', '2', filhaId: 1));

    CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::Un);
})->throws(CalculoInvalido::class, 'ciclo de embalagens');

it('limita a profundidade a 3 níveis', function () {
    $mapa = embalagens(
        new DadosEmbalagem(1, 'Sachê', '1', Unidade::Un),
        new DadosEmbalagem(2, 'Caixa', '400', filhaId: 1),
        new DadosEmbalagem(3, 'Fardo', '10', filhaId: 2),
        new DadosEmbalagem(4, 'Palete', '20', filhaId: 3),
    );

    expect((string) CalculadoraEmbalagem::conteudoBase(3, $mapa, Unidade::Un))->toBe('4000');

    CalculadoraEmbalagem::conteudoBase(4, $mapa, Unidade::Un);
})->throws(CalculoInvalido::class, 'profundidade');

it('exige que a embalagem filha seja do mesmo insumo', function () {
    $mapa = embalagens(new DadosEmbalagem(2, 'Caixa', '400', filhaId: 99));

    CalculadoraEmbalagem::conteudoBase(2, $mapa, Unidade::Un);
})->throws(CalculoInvalido::class, 'mesmo insumo');

it('exige exatamente um entre unidade e embalagem filha', function (DadosEmbalagem $embalagem) {
    CalculadoraEmbalagem::conteudoBase(1, embalagens($embalagem), Unidade::Un);
})->with([
    'nenhum' => fn () => new DadosEmbalagem(1, 'Caixa', '10'),
    'os dois' => fn () => new DadosEmbalagem(1, 'Caixa', '10', Unidade::Un, 1),
])->throws(CalculoInvalido::class);

it('bloqueia unidade de outro grupo (ml num insumo em g)', function () {
    $mapa = embalagens(new DadosEmbalagem(1, 'Garrafa', '1', Unidade::L));

    CalculadoraEmbalagem::conteudoBase(1, $mapa, Unidade::G);
})->throws(CalculoInvalido::class, 'unidade incompatível');

it('monta a frase de conferência', function (int $id, Unidade $base, string $frase) {
    $mapa = embalagens(
        new DadosEmbalagem(1, 'Sachê', '1', Unidade::Un),
        new DadosEmbalagem(2, 'Caixa', '400.000', filhaId: 1),
        new DadosEmbalagem(3, 'Pacote', '1.000', Unidade::Kg),
        new DadosEmbalagem(4, 'Pacote', '500', Unidade::G),
        new DadosEmbalagem(5, 'Pacote', null, Unidade::Un),
        new DadosEmbalagem(6, 'Fardo', '10', filhaId: 2),
    );

    expect(CalculadoraEmbalagem::fraseConferencia($id, $mapa, $base))->toBe($frase);
})->with([
    [2, Unidade::Un, '1 Caixa = 400 Sachês = 400 un'],
    [3, Unidade::G, '1 Pacote = 1 kg = 1.000 g'],
    [4, Unidade::G, '1 Pacote = 500 g'],
    [1, Unidade::Un, '1 Sachê = 1 un'],
    [5, Unidade::Un, '1 Pacote = ? (conteúdo pendente)'],
    [6, Unidade::Un, '1 Fardo = 10 Caixas = 4.000 un'],
]);
