<?php

use App\Domain\Compras\ListaCompras;
use Brick\Math\BigDecimal;

beforeEach(function () {
    // café coado 100 ml: 7,5 g de café + 1 copo; pão de queijo: 40 g de massa crua (20 g de polvilho, 10 g de manteiga)
    $this->coeficientes = [
        1 => ['cafe' => BigDecimal::of('7.5'), 'copo' => BigDecimal::of('1')],
        2 => ['polvilho' => BigDecimal::of('20'), 'manteiga' => BigDecimal::of('10')],
        3 => ['manteiga' => BigDecimal::of('4')],
    ];
    $this->conteudos = ['cafe' => '500', 'copo' => '1000', 'polvilho' => '1000', 'manteiga' => '200'];
    $this->custos = ['cafe' => '0.043980', 'copo' => '0.294500', 'polvilho' => '0.006090', 'manteiga' => null];
});

it('soma o mesmo insumo de várias fichas e arredonda as embalagens para cima (caso 17.1)', function () {
    $linhas = ListaCompras::calcular([1 => '140', 2 => '84', 3 => '75', 4 => '10'], $this->coeficientes, null, $this->conteudos, $this->custos);

    $resumo = array_map(fn ($l) => [(string) $l->necessario, $l->embalagens, (string) $l->sobra, $l->custo ? (string) $l->custo : null], $linhas);

    expect($resumo)->toBe([
        // 140 × 7,5 = 1050 g → 3 pacotes de 500 g (1500 g; sobram 450) × 0,04398
        'cafe' => ['1050.000', 3, '450.000', '65.97'],
        'copo' => ['140.000', 1, '860.000', '294.50'],
        'polvilho' => ['1680.000', 2, '320.000', '12.18'],
        // 84 × 10 + 75 × 4 = 1140 g → 6 tabletes de 200 g; sem custo
        'manteiga' => ['1140.000', 6, '60.000', null],
    ]);
});

it('desconta o estoque sem deixar negativo; produto zerado ou sem ficha não entra (caso 17.1)', function () {
    $linhas = ListaCompras::calcular([1 => '140', 2 => '0'], $this->coeficientes, ['cafe' => '800', 'copo' => '-20'], $this->conteudos, $this->custos);

    expect(array_keys($linhas))->toBe(['cafe', 'copo'])
        ->and((string) $linhas['cafe']->aComprar)->toBe('250.000')
        ->and($linhas['cafe']->embalagens)->toBe(1)
        // saldo negativo conta como 0
        ->and((string) $linhas['copo']->aComprar)->toBe('140.000');

    // estoque cobre tudo: a comprar 0, nenhuma embalagem, custo 0
    $sobrando = ListaCompras::calcular([1 => '10'], $this->coeficientes, ['cafe' => '5000', 'copo' => '50'], $this->conteudos, $this->custos);
    expect((string) $sobrando['cafe']->aComprar)->toBe('0')
        ->and($sobrando['cafe']->embalagens)->toBe(0)
        ->and((string) $sobrando['cafe']->custo)->toBe('0.00');
});

it('sem embalagem de compra, fica na unidade base e o custo vai pela quantidade', function () {
    $linhas = ListaCompras::calcular([1 => '10'], $this->coeficientes, null, ['copo' => '1000'], ['cafe' => '0.043980']);

    expect($linhas['cafe']->embalagens)->toBeNull()
        ->and($linhas['cafe']->comprado)->toBeNull()
        ->and((string) $linhas['cafe']->custo)->toBe('3.30');
});

it('quantidade pela média de vendas, para cima (caso 17.2)', function () {
    // 250 cafés em 20 dias com fechamento → 12,5/dia × 7 = 87,5 → 88
    expect(ListaCompras::quantidadePelaMedia('250', 20, 7))->toBe(88)
        ->and(ListaCompras::quantidadePelaMedia('140', 20, 7))->toBe(49)
        ->and(ListaCompras::quantidadePelaMedia('0', 20, 7))->toBe(0)
        ->and(ListaCompras::quantidadePelaMedia('30', 0, 7))->toBe(0);
});
