<?php

use App\Domain\Custos\CalculadoraFicha;
use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosCustoAdicional;
use App\Domain\Custos\DadosInsumoCusto;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\DadosProduto;
use App\Domain\Custos\StatusCmv;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use Brick\Math\RoundingMode;

function insumosProduto(string $custoCafe = '0.043980'): array
{
    return [
        1 => new DadosInsumoCusto(1, 'Café Estrada Real', Unidade::G, $custoCafe),
        2 => new DadosInsumoCusto(2, 'Açúcar sachê', Unidade::Un, '0.049500'),
        3 => new DadosInsumoCusto(3, 'Copo de papel', Unidade::Un, '0.294500'),
        4 => new DadosInsumoCusto(4, 'Palito', Unidade::Un, null),
        5 => new DadosInsumoCusto(5, 'Guardanapo', Unidade::Un, '0.052000'),
    ];
}

function preparacoesProduto(): array
{
    return [10 => new DadosPreparacao(10, 'Café coado (lote)', '2', Unidade::L, [
        new DadosComponente(TipoItem::Insumo, 1, '150', Unidade::G),
    ])];
}

function cafeCoado100(string $preco = '3.25', string $rendimento = '1'): DadosProduto
{
    return new DadosProduto(
        id: 1,
        nome: 'Café coado 100 ml',
        rendimento: $rendimento,
        precoVenda: $preco,
        cmvAlvo: '0.25',
        componentes: [
            new DadosComponente(TipoItem::Preparacao, 10, '100', Unidade::Ml),
            new DadosComponente(TipoItem::Insumo, 2, '1', Unidade::Un),
            new DadosComponente(TipoItem::Insumo, 3, '1', Unidade::Un),
            new DadosComponente(TipoItem::Insumo, 4, '1', Unidade::Un),
            new DadosComponente(TipoItem::Insumo, 5, '1', Unidade::Un),
        ],
        custosAdicionais: [
            new DadosCustoAdicional('Água + energia', '0.05', true),
        ],
    );
}

it('calcula o café coado 100 ml igual à planilha (caso 3.1)', function () {
    $r = CalculadoraFicha::calcularProduto(cafeCoado100(), preparacoesProduto(), insumosProduto());

    expect((string) $r->linhas[0]->custoLinha)->toBe('0.329850')
        ->and((string) $r->custoUnitario)->toBe('0.775850')
        ->and((string) $r->cmvPercentual->toScale(4, RoundingMode::HalfUp))->toBe('0.2387')
        ->and((string) $r->precoSugerido->toScale(4, RoundingMode::HalfUp))->toBe('3.1034')
        ->and((string) $r->margemContribuicao)->toBe('2.474150')
        ->and((string) $r->markup->toScale(4, RoundingMode::HalfUp))->toBe('4.1890')
        ->and($r->status)->toBe(StatusCmv::Ok)
        ->and($r->incompleto)->toBeTrue()
        ->and($r->itensSemCusto)->toBe(['Palito']);
});

it('desconta taxas de venda só da margem (caso 3.2)', function () {
    $r = CalculadoraFicha::calcularProduto(cafeCoado100(), preparacoesProduto(), insumosProduto(), taxasVenda: '0.03');

    expect((string) $r->margemContribuicao)->toBe('2.376650')
        ->and((string) $r->cmvPercentual->toScale(4, RoundingMode::HalfUp))->toBe('0.2387')
        ->and((string) $r->precoSugerido->toScale(4, RoundingMode::HalfUp))->toBe('3.1034');
});

it('fica acima do alvo com o café mais caro (caso 3.3)', function () {
    $r = CalculadoraFicha::calcularProduto(cafeCoado100(), preparacoesProduto(), insumosProduto('0.060000'));

    expect((string) $r->linhas[0]->custoLinha)->toBe('0.450000')
        ->and((string) $r->custoUnitario)->toBe('0.896000')
        ->and((string) $r->cmvPercentual->toScale(4, RoundingMode::HalfUp))->toBe('0.2757')
        ->and($r->status)->toBe(StatusCmv::AcimaDoAlvo);
});

it('ignora custo adicional que não entra no CMV', function () {
    $produto = new DadosProduto(1, 'Teste', '1', '5.00', '0.30', [], [
        new DadosCustoAdicional('Entra', '1.50', true),
        new DadosCustoAdicional('Não entra', '9.99', false),
    ]);

    $r = CalculadoraFicha::calcularProduto($produto, [], []);

    expect((string) $r->custoUnitario)->toBe('1.500000')
        ->and((string) $r->custoAdicionais)->toBe('1.5000')
        ->and((string) $r->cmvPercentual->toScale(4, RoundingMode::HalfUp))->toBe('0.3000')
        ->and($r->status)->toBe(StatusCmv::Ok);
});

it('divide os componentes pelo rendimento quando a ficha é por lote', function () {
    // Assadeira: 1 kg de café (43,98) rende 12 fatias; + R$ 0,10 de embalagem por fatia
    $produto = new DadosProduto(1, 'Fatia', '12', '8.00', '0.30', [
        new DadosComponente(TipoItem::Insumo, 1, '1', Unidade::Kg),
    ], [new DadosCustoAdicional('Embalagem', '0.10', true)]);

    $r = CalculadoraFicha::calcularProduto($produto, [], insumosProduto());

    // 43,98 ÷ 12 = 3,665 + 0,10
    expect((string) $r->custoUnitario)->toBe('3.765000');
});

it('não divide por zero sem preço ou sem custo', function () {
    $semPreco = CalculadoraFicha::calcularProduto(cafeCoado100('0'), preparacoesProduto(), insumosProduto());
    $semCusto = CalculadoraFicha::calcularProduto(new DadosProduto(1, 'Vazio', '1', '5.00', '0.30', [], []), [], []);

    expect($semPreco->cmvPercentual)->toBeNull()
        ->and($semPreco->status)->toBe(StatusCmv::SemPreco)
        ->and($semCusto->markup)->toBeNull()
        ->and($semCusto->custoUnitario->isZero())->toBeTrue();
});
