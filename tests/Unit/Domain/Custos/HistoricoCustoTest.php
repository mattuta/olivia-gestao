<?php

use App\Domain\Custos\CompraRegistrada;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\HistoricoCusto;
use App\Domain\Custos\SimuladorVariacao;
use App\Domain\Custos\Unidade;

/** Café: A = 3 Pacotes (500 g) por 65,97; B = 2 Pacotes por 50,00; C = dois itens de 2 Pacotes (50,00 + 39,94). */
function comprasHistorico(): array
{
    return [
        new CompraRegistrada(3, '2026-11-15', '50.00', '1000'),
        new CompraRegistrada(1, '2026-11-01', '65.97', '1500'),
        new CompraRegistrada(2, '2026-11-10', '50.00', '1000'),
        new CompraRegistrada(3, '2026-11-15', '39.94', '1000'),
    ];
}

it('calcula a variação do custo sobre a compra anterior e o alerta de alta (caso 9.1)', function () {
    $pontos = HistoricoCusto::porCompra(comprasHistorico());

    expect(array_map(fn ($p) => $p->compraId, $pontos))->toBe([1, 2, 3])
        ->and($pontos[0]->variacao)->toBeNull()
        ->and((string) $pontos[1]->custoAnterior)->toBe('0.043980')
        ->and((string) $pontos[1]->custoUnitario)->toBe('0.050000')
        ->and((string) $pontos[1]->variacao)->toBe('0.136880')
        ->and($pontos[1]->altaAcimaDe('0.10'))->toBeTrue()
        ->and($pontos[1]->altaAcimaDe('0.15'))->toBeFalse();
});

it('soma os itens da mesma compra e não alerta queda (caso 9.2)', function () {
    $ponto = HistoricoCusto::porCompra(comprasHistorico())[2];

    expect((string) $ponto->quantidadeBase)->toBe('2000')
        ->and((string) $ponto->precoTotal)->toBe('89.94')
        ->and((string) $ponto->custoUnitario)->toBe('0.044970')
        ->and((string) $ponto->variacao)->toBe('-0.100600')
        ->and($ponto->altaAcimaDe('0.10'))->toBeFalse();
});

it('limite zero ou vazio desliga o alerta e a primeira compra nunca alerta (caso 9.3)', function () {
    [$primeira, $alta] = HistoricoCusto::porCompra(comprasHistorico());

    expect($alta->altaAcimaDe('0'))->toBeFalse()
        ->and($alta->altaAcimaDe(null))->toBeFalse()
        ->and($primeira->altaAcimaDe('0.01'))->toBeFalse()
        ->and(HistoricoCusto::porCompra([]))->toBe([])
        ->and(HistoricoCusto::variacao('0', '0.05'))->toBeNull();
});

it('substitui o custo de um insumo sem mexer nos outros', function () {
    $insumos = [
        1 => new DadosInsumoCusto(1, 'Café', Unidade::G, '0.050000'),
        2 => new DadosInsumoCusto(2, 'Copo', Unidade::Un, '0.294500'),
    ];

    $antes = SimuladorVariacao::substituir($insumos, 1, '0.043980');

    expect($antes[1]->custoUnitarioBase)->toBe('0.043980')
        ->and($antes[2])->toBe($insumos[2])
        ->and($insumos[1]->custoUnitarioBase)->toBe('0.050000');
});
