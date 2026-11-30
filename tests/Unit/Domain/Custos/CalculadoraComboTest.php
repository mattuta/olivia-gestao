<?php

use App\Domain\Custos\CalculadoraCombo;
use App\Domain\Custos\CalculadoraComposicao;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosCombo;
use App\Domain\Custos\DadosItemCombo;
use App\Domain\Custos\StatusCmv;

/** 2 pães de queijo (custo 0,80, preço 4,00) + 1 café coado 100 ml (caso 3.1: custo 0,7759, preço 3,25). */
function comboCafeComPao(string $preco = '10.00', string $alvo = '0.30', bool $cafeIncompleto = false): DadosCombo
{
    return new DadosCombo('Café com pão de queijo', $preco, $alvo, [
        new DadosItemCombo('Pão de queijo', '2', '0.800000', '4.00'),
        new DadosItemCombo('Café coado 100 ml', '1', '0.775900', '3.25', $cafeIncompleto),
    ]);
}

it('calcula custo, preço avulso, desconto, CMV, preço sugerido e margem do combo', function () {
    $r = CalculadoraCombo::calcular(comboCafeComPao());

    expect((string) $r->custo)->toBe('2.375900')
        ->and((string) $r->precoAvulso)->toBe('11.250000')
        ->and((string) $r->desconto)->toBe('0.1111111111')
        ->and((string) $r->cmvPercentual)->toBe('0.2375900000')
        ->and($r->status)->toBe(StatusCmv::Ok)
        ->and((string) $r->precoSugerido)->toBe('7.919667')
        ->and((string) $r->descontoMaximo)->toBe('0.2960296000')
        ->and((string) $r->margemContribuicao)->toBe('7.624100')
        ->and((string) $r->margemAvulsa)->toBe('8.874100')
        ->and((string) $r->markup)->toBe('4.2089313523')
        ->and($r->incompleto)->toBeFalse()
        ->and(array_map(fn ($linha) => (string) $linha->custo, $r->linhas))->toBe(['1.600000', '0.775900']);
});

it('desconta as taxas de venda na margem do combo e na avulsa, sem mudar o CMV', function () {
    $r = CalculadoraCombo::calcular(comboCafeComPao(), '0.02');

    expect((string) $r->margemContribuicao)->toBe('7.424100')
        ->and((string) $r->margemAvulsa)->toBe('8.649100')
        ->and((string) $r->cmvPercentual)->toBe('0.2375900000');
});

it('fica acima do alvo quando o desconto passa do máximo', function () {
    $r = CalculadoraCombo::calcular(comboCafeComPao(preco: '7.50'));

    expect($r->status)->toBe(StatusCmv::AcimaDoAlvo)
        ->and((string) $r->desconto)->toBe('0.3333333333');
});

it('sem preço: sem CMV nem desconto, mas com preço sugerido', function () {
    $r = CalculadoraCombo::calcular(comboCafeComPao(preco: '0'));

    expect($r->status)->toBe(StatusCmv::SemPreco)
        ->and($r->cmvPercentual)->toBeNull()
        ->and((string) $r->precoSugerido)->toBe('7.919667');
});

it('desconto máximo negativo quando os produtos avulsos já passam do alvo', function () {
    $r = CalculadoraCombo::calcular(comboCafeComPao(alvo: '0.20'));

    // sugerido 11,8795 > avulso 11,25: nem o preço cheio cabe no alvo
    expect($r->descontoMaximo->isNegative())->toBeTrue();
});

it('avisa produto com custo incompleto', function () {
    $r = CalculadoraCombo::calcular(comboCafeComPao(cafeIncompleto: true));

    expect($r->incompleto)->toBeTrue()
        ->and($r->itensSemCusto)->toBe(['Café coado 100 ml']);
});

it('bloqueia quantidade zero', function () {
    CalculadoraCombo::calcular(new DadosCombo('X', '5', '0.30', [new DadosItemCombo('Pão de queijo', '0', '0.80', '4.00')]));
})->throws(CalculoInvalido::class);

it('combo vazio custa zero e não divide por zero', function () {
    $r = CalculadoraCombo::calcular(new DadosCombo('Vazio', '5', '0.30', []));

    expect($r->custo->isZero())->toBeTrue()
        ->and($r->desconto)->toBeNull()
        ->and($r->descontoMaximo)->toBeNull()
        ->and($r->markup)->toBeNull();
});

it('mostra quanto cada produto pesa no custo do combo', function () {
    $composicao = CalculadoraComposicao::doCombo(CalculadoraCombo::calcular(comboCafeComPao()));

    expect(array_map(fn ($fatia) => $fatia->nome, $composicao->fatias))->toBe(['Pão de queijo', 'Café coado 100 ml'])
        ->and((string) $composicao->fatias[0]->fracaoCusto)->toBe('0.6734290164')
        ->and($composicao->unidadeComum)->toBeNull();
});
