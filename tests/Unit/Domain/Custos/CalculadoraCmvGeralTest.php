<?php

use App\Domain\Custos\CalculadoraCmvGeral;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\ItemMix;
use App\Domain\Custos\LeitorVendasCsv;
use App\Domain\Custos\SimuladorVariacao;
use App\Domain\Custos\Unidade;
use Brick\Math\RoundingMode;

function mix41(): array
{
    return [
        new ItemMix(1, 'Café coado 100 ml', custoUnitario: '0.775850', precoVenda: '3.25', quantidade: '100'),
        new ItemMix(2, 'Produto teste', custoUnitario: '1.500000', precoVenda: '5.00', quantidade: '50'),
    ];
}

it('calcula o CMV geral pelo mix de vendas (caso 4.1)', function () {
    $r = CalculadoraCmvGeral::doMix(mix41());

    expect((string) $r->custoTotal)->toBe('152.585000')
        ->and($r->faturamentoTotal->isEqualTo('575.000000'))->toBeTrue()
        ->and((string) $r->cmvGeral->toScale(4, RoundingMode::HalfUp))->toBe('0.2654');
});

it('detalha cada produto do mix com faturamento, custo e margem total', function () {
    $r = CalculadoraCmvGeral::doMix(mix41(), taxasVenda: '0.03');

    $cafe = $r->linhas[0];

    expect((string) $cafe->custoTotal)->toBe('77.585000')
        ->and($cafe->faturamento->isEqualTo('325'))->toBeTrue()
        // 325 − 77,585 − 9,75 de taxas
        ->and((string) $cafe->margemTotal)->toBe('237.665000')
        ->and((string) $cafe->cmv->toScale(4, RoundingMode::HalfUp))->toBe('0.2387')
        ->and((string) $r->linhas[1]->participacaoFaturamento->toScale(4, RoundingMode::HalfUp))->toBe('0.4348');
});

it('não divide por zero sem vendas ou com produto sem preço', function () {
    $vazio = CalculadoraCmvGeral::doMix([]);
    $semPreco = CalculadoraCmvGeral::doMix([new ItemMix(1, 'Brinde', '1.00', '0', '10')]);

    expect($vazio->cmvGeral)->toBeNull()
        ->and($vazio->custoTotal->isZero())->toBeTrue()
        ->and($semPreco->cmvGeral)->toBeNull()
        ->and($semPreco->linhas[0]->cmv)->toBeNull();
});

it('soma quantidades do mesmo produto lançado duas vezes', function () {
    $r = CalculadoraCmvGeral::doMix([
        new ItemMix(1, 'Café', '0.775850', '3.25', '60'),
        new ItemMix(1, 'Café', '0.775850', '3.25', '40'),
    ]);

    expect($r->linhas)->toHaveCount(1)
        ->and((string) $r->linhas[0]->custoTotal)->toBe('77.585000');
});

it('calcula o CMV médio do cardápio sem ponderar (média simples)', function () {
    $media = CalculadoraCmvGeral::mediaCardapio(['0.2387', '0.3000', null]);

    expect((string) $media->toScale(4, RoundingMode::HalfUp))->toBe('0.2694')
        ->and(CalculadoraCmvGeral::mediaCardapio([]))->toBeNull();
});

it('aplica variação percentual no custo de um insumo sem mexer nos outros', function () {
    $insumos = [
        1 => new DadosInsumoCusto(1, 'Café', Unidade::G, '0.043980'),
        2 => new DadosInsumoCusto(2, 'Copo', Unidade::Un, '0.294500'),
        3 => new DadosInsumoCusto(3, 'Palito', Unidade::Un, null),
    ];

    $mais10 = SimuladorVariacao::aplicar($insumos, 1, '0.10');
    $menos50 = SimuladorVariacao::aplicar($insumos, 2, '-0.5');

    expect($mais10[1]->custoUnitarioBase)->toBe('0.048378')
        ->and($mais10[2]->custoUnitarioBase)->toBe('0.294500')
        ->and($menos50[2]->custoUnitarioBase)->toBe('0.147250')
        ->and(SimuladorVariacao::aplicar($insumos, 3, '0.10')[3]->custoUnitarioBase)->toBeNull()
        ->and($insumos[1]->custoUnitarioBase)->toBe('0.043980');
});

it('bloqueia variação que deixaria custo negativo', function () {
    SimuladorVariacao::aplicar([1 => new DadosInsumoCusto(1, 'Café', Unidade::G, '0.04')], 1, '-1.5');
})->throws(InvalidArgumentException::class);

it('lê CSV de vendas com ponto e vírgula, vírgula decimal e cabeçalho', function () {
    $csv = "produto;quantidade\nCafé coado 100 ml;100\n\"Pão de queijo; tradicional\";12,5\n;3\nBolo;abc\n";

    $leitura = LeitorVendasCsv::ler($csv);

    expect($leitura->linhas)->toHaveCount(2)
        ->and($leitura->linhas[0]->produto)->toBe('Café coado 100 ml')
        ->and($leitura->linhas[0]->quantidade)->toBe('100')
        ->and($leitura->linhas[1]->produto)->toBe('Pão de queijo; tradicional')
        ->and($leitura->linhas[1]->quantidade)->toBe('12.5')
        ->and($leitura->erros)->toBe([
            'Linha 4: produto vazio.',
            'Linha 5: quantidade inválida ("abc").',
        ]);
});

it('lê CSV separado por vírgula e sem cabeçalho', function () {
    $leitura = LeitorVendasCsv::ler("Café coado 100 ml,100\r\nProduto teste,50\r\n");

    expect($leitura->linhas)->toHaveCount(2)
        ->and($leitura->linhas[1]->quantidade)->toBe('50')
        ->and($leitura->erros)->toBe([]);
});
