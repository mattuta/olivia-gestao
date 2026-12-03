<?php

use App\Domain\Vendas\CalculadoraVenda;
use App\Domain\Vendas\ConferenciaCaixa;
use App\Domain\Vendas\ConsolidadorDia;
use App\Domain\Vendas\DadosItemVenda;
use App\Domain\Vendas\DadosPagamento;
use App\Domain\Vendas\DadosVendaDia;
use App\Domain\Vendas\DivisaoConta;
use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;

/** Casos 19.x de `05-casos-de-teste.md`: café 3,25, pão de queijo 4,00, suco 3,00; combo 2 pães + 1 café a 10,00. */
const PDV_CAFE = 1;
const PDV_PAO = 2;
const PDV_SUCO = 3;
const PDV_DINHEIRO = 10;
const PDV_PIX = 11;
const PDV_CREDITO = 12;

function pdvCafe(string $desconto = '0'): DadosItemVenda
{
    return new DadosItemVenda('Café coado 100 ml', '1', '3.25', $desconto, PDV_CAFE);
}

function pdvPaes(string $quantidade = '2', string $desconto = '0'): DadosItemVenda
{
    return new DadosItemVenda('Pão de queijo', $quantidade, '4.00', $desconto, PDV_PAO);
}

function pdvCombo(string $quantidade = '1'): DadosItemVenda
{
    return new DadosItemVenda('Café com pão de queijo', $quantidade, '10.00', composicao: [PDV_PAO => '2', PDV_CAFE => '1']);
}

it('calcula o total e o troco em dinheiro (19.1)', function () {
    $venda = CalculadoraVenda::calcular([pdvCafe(), pdvPaes()]);

    expect((string) $venda->total)->toBe('11.25')
        ->and((string) CalculadoraVenda::troco('11.25', [new DadosPagamento(PDV_DINHEIRO, '11.25', true, '20.00')]))->toBe('8.75');
});

it('divide o pagamento em vários meios, com troco só no dinheiro (19.2)', function () {
    $troco = CalculadoraVenda::troco('11.25', [
        new DadosPagamento(PDV_PIX, '5.00'),
        new DadosPagamento(PDV_DINHEIRO, '6.25', true, '10.00'),
    ]);

    expect((string) $troco)->toBe('3.75');
    expect(fn () => CalculadoraVenda::troco('11.25', [new DadosPagamento(PDV_PIX, '5.00'), new DadosPagamento(PDV_CREDITO, '6.00')]))
        ->toThrow(VendaInvalida::class, 'não batem');
    expect(fn () => CalculadoraVenda::troco('11.25', [new DadosPagamento(PDV_PIX, '12.00')]))
        ->toThrow(VendaInvalida::class, 'não batem');
    expect(fn () => CalculadoraVenda::troco('11.25', [new DadosPagamento(PDV_PIX, '11.25', false, '12.00')]))
        ->toThrow(VendaInvalida::class, 'Só o pagamento em dinheiro');
    expect(fn () => CalculadoraVenda::troco('11.25', [new DadosPagamento(PDV_DINHEIRO, '11.25', true, '10.00')]))
        ->toThrow(VendaInvalida::class, 'não pode ser menor');
});

it('rateia o desconto da venda pelos itens com a sobra no maior (19.3)', function () {
    $suco = new DadosItemVenda('Suco 300 ml', '1', '3.00', produtoId: PDV_SUCO);
    $venda = CalculadoraVenda::calcular([pdvCafe(), pdvPaes(), $suco], '0.03');

    expect(array_map(fn ($linha) => (string) $linha->descontoRateado, $venda->linhas))->toBe(['0.01', '0.01', '0.01'])
        ->and(array_map(fn ($linha) => (string) $linha->valor, $venda->linhas))->toBe(['3.24', '7.99', '2.99'])
        ->and((string) $venda->total)->toBe('14.22');

    $dezPorCento = CalculadoraVenda::descontoPercentual('14.25', '0.10');
    $venda = CalculadoraVenda::calcular([pdvCafe(), pdvPaes(), $suco], $dezPorCento);

    expect($dezPorCento)->toBe('1.43')
        ->and(array_map(fn ($linha) => (string) $linha->descontoRateado, $venda->linhas))->toBe(['0.33', '0.80', '0.30'])
        ->and((string) $venda->total)->toBe('12.82');
});

it('aplica o desconto do item antes do rateio e valida os limites', function () {
    $venda = CalculadoraVenda::calcular([pdvCafe('0.25'), pdvPaes()], '1.00');

    expect((string) $venda->bruto)->toBe('11.25')
        ->and((string) $venda->subtotal)->toBe('11.00')
        ->and((string) $venda->total)->toBe('10.00')
        ->and((string) $venda->descontoTotal())->toBe('1.25');

    expect(fn () => CalculadoraVenda::calcular([]))->toThrow(VendaInvalida::class, 'pelo menos um item');
    expect(fn () => CalculadoraVenda::calcular([pdvPaes('0')]))->toThrow(VendaInvalida::class, 'maior que zero');
    expect(fn () => CalculadoraVenda::calcular([pdvCafe('3.26')]))->toThrow(VendaInvalida::class, 'desconto de');
    expect(fn () => CalculadoraVenda::calcular([pdvCafe()], '3.26'))->toThrow(VendaInvalida::class, 'desconto da venda');
    expect(fn () => CalculadoraVenda::calcular([pdvCafe()], '-0.01'))->toThrow(VendaInvalida::class, 'desconto da venda');
});

it('arredonda o bruto de quantidade fracionada a 2 casas', function () {
    $venda = CalculadoraVenda::calcular([new DadosItemVenda('Café coado 100 ml', '0.5', '3.25', produtoId: PDV_CAFE)]);

    expect((string) $venda->total)->toBe('1.63');
});

it('vende a cortesia com total zero e sem pagamento, acima do limite do colaborador (19.5)', function () {
    $venda = CalculadoraVenda::calcular([pdvPaes('1', '4.00')]);

    expect((string) $venda->total)->toBe('0.00')
        ->and((string) CalculadoraVenda::troco('0.00', []))->toBe('0.00')
        ->and(CalculadoraVenda::excedeLimiteDesconto($venda, '0.10'))->toBeTrue()
        ->and(CalculadoraVenda::excedeLimiteDesconto(CalculadoraVenda::calcular([pdvCafe(), pdvPaes()], '1.12'), '0.10'))->toBeFalse()
        ->and(CalculadoraVenda::excedeLimiteDesconto(CalculadoraVenda::calcular([pdvCafe(), pdvPaes()], '1.13'), '0.10'))->toBeTrue();
});

it('confere o dinheiro do caixa (19.6)', function () {
    $conferencia = ConferenciaCaixa::calcular('100.00', ['11.25', '6.25'], ['50.00'], ['80.00'], '87.00');

    expect((string) $conferencia->esperado)->toBe('87.50')
        ->and((string) $conferencia->diferenca)->toBe('-0.50');

    $semContagem = ConferenciaCaixa::calcular('100.00', [], [], []);

    expect((string) $semContagem->esperado)->toBe('100.00')
        ->and($semContagem->contado)->toBeNull()
        ->and($semContagem->diferenca)->toBeNull();

    expect(fn () => ConferenciaCaixa::calcular('100.00', [], [], ['-1']))->toThrow(VendaInvalida::class);
});

it('consolida o dia para o fechamento, com combo explodido e cancelada de fora (19.4 e 19.7)', function () {
    $dia = ConsolidadorDia::consolidar([
        new DadosVendaDia(StatusVenda::Paga, '11.25', [pdvCafe(), pdvPaes()], [PDV_DINHEIRO => '11.25']),
        new DadosVendaDia(StatusVenda::Paga, '11.25', [pdvCafe(), pdvPaes()], [PDV_PIX => '5.00', PDV_DINHEIRO => '6.25']),
        new DadosVendaDia(StatusVenda::Paga, '10.00', [pdvCombo()], [PDV_CREDITO => '10.00']),
        new DadosVendaDia(StatusVenda::Paga, '0.00', [pdvPaes('1', '4.00')], []),
        new DadosVendaDia(StatusVenda::Cancelada, '3.25', [pdvCafe()], [PDV_PIX => '3.25']),
    ]);

    expect(array_map('strval', $dia->pagamentos))->toBe([PDV_DINHEIRO => '17.50', PDV_PIX => '5.00', PDV_CREDITO => '10.00'])
        ->and((string) $dia->faturamento)->toBe('32.50')
        ->and($dia->numVendas)->toBe(3)
        ->and(array_map('strval', $dia->vendas))->toBe([PDV_CAFE => '3.000', PDV_PAO => '7.000']);
});

it('explode o combo pela quantidade vendida e pela composição gravada (19.4)', function () {
    $dia = ConsolidadorDia::consolidar([
        new DadosVendaDia(StatusVenda::Paga, '20.00', [pdvCombo('2')], [PDV_PIX => '20.00']),
    ]);

    expect(array_map('strval', $dia->vendas))->toBe([PDV_CAFE => '2.000', PDV_PAO => '4.000']);
});

it('dia sem venda paga não tem faturamento nem vendas', function () {
    $dia = ConsolidadorDia::consolidar([
        new DadosVendaDia(StatusVenda::Cancelada, '3.25', [pdvCafe()], [PDV_PIX => '3.25']),
    ]);

    expect($dia->pagamentos)->toBe([])
        ->and((string) $dia->faturamento)->toBe('0.00')
        ->and($dia->numVendas)->toBe(0)
        ->and($dia->vendas)->toBe([]);
});

it('divide a conta em partes iguais com os centavos na primeira e calcula o que falta (19.10)', function () {
    expect(DivisaoConta::partesIguais('17.50', 3))->toBe(['5.84', '5.83', '5.83'])
        ->and(DivisaoConta::partesIguais('9.90', 2))->toBe(['4.95', '4.95'])
        ->and(DivisaoConta::partesIguais('0.05', 3))->toBe(['0.03', '0.01', '0.01'])
        ->and(DivisaoConta::partesIguais('10', 1))->toBe(['10.00'])
        ->and((string) DivisaoConta::restante('15.75', ['5.85', '4.95']))->toBe('4.95');

    expect(fn () => DivisaoConta::partesIguais('10', 0))->toThrow(VendaInvalida::class);
});
