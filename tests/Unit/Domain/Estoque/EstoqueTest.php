<?php

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Estoque\CalculadoraCmvReal;
use App\Domain\Estoque\CalculadoraEstoque;
use App\Domain\Estoque\DadosConsumoInsumo;
use App\Domain\Estoque\EventoEstoque;
use App\Domain\Estoque\TipoEvento;

function compraCafe(string $data, string $gramas, string $valor): EventoEstoque
{
    return new EventoEstoque($data, TipoEvento::Compra, $gramas, $valor);
}

it('calcula a média ponderada depois de uma saída (caso 8.1)', function () {
    // 1500 g a 0,04398 → sai 500 g → compra 500 g por 30,00: (1000 × 0,04398 + 30) ÷ 1500
    $posicao = CalculadoraEstoque::processar([
        compraCafe('2026-11-01', '1500', '65.97'),
        new EventoEstoque('2026-11-03', TipoEvento::Saida, '500'),
        compraCafe('2026-11-05', '500', '30.00'),
    ]);

    expect((string) $posicao->saldo)->toBe('1500')
        ->and((string) $posicao->custoMedio)->toBe('0.049320')
        ->and($posicao->ultimaContagem)->toBeNull();
});

it('usa a contagem do inventário como saldo na média ponderada (caso 8.2)', function () {
    // contagem 200 g → compra 500 g por 30,00: (200 × 0,04398 + 30) ÷ 700 = 0,0554228…
    $posicao = CalculadoraEstoque::processar([
        compraCafe('2026-11-01', '1500', '65.97'),
        new EventoEstoque('2026-11-04', TipoEvento::Contagem, '200'),
        compraCafe('2026-11-05', '500', '30.00'),
    ]);

    expect((string) $posicao->saldo)->toBe('700')
        ->and((string) $posicao->custoMedio)->toBe('0.055423')
        ->and($posicao->ultimaContagem)->toBe('2026-11-04')
        ->and((string) $posicao->extrato[1]->movimento)->toBe('-1300');
});

it('recomeça o custo médio pela compra quando o saldo é zero ou negativo (caso 8.3)', function () {
    $zerado = CalculadoraEstoque::processar([
        compraCafe('2026-11-01', '1500', '65.97'),
        new EventoEstoque('2026-11-04', TipoEvento::Contagem, '0'),
        compraCafe('2026-11-05', '500', '30.00'),
    ]);

    $negativo = CalculadoraEstoque::processar([
        compraCafe('2026-11-01', '1500', '65.97'),
        new EventoEstoque('2026-11-02', TipoEvento::Saida, '2000'),
        compraCafe('2026-11-05', '500', '30.00'),
    ]);

    expect((string) $zerado->custoMedio)->toBe('0.060000')
        ->and((string) $negativo->custoMedio)->toBe('0.060000')
        ->and((string) $negativo->saldo)->toBe('0');
});

it('conta o inventário no fim do dia, depois das compras do mesmo dia', function () {
    $posicao = CalculadoraEstoque::processar([
        new EventoEstoque('2026-11-05', TipoEvento::Contagem, '300'),
        compraCafe('2026-11-05', '500', '30.00'),
    ]);

    expect((string) $posicao->saldo)->toBe('300')
        ->and($posicao->extrato[0]->evento->tipo)->toBe(TipoEvento::Compra);
});

it('entrada avulsa soma ao saldo sem mudar o custo médio e saída pode deixar saldo negativo', function () {
    $posicao = CalculadoraEstoque::processar([
        compraCafe('2026-11-01', '500', '30.00'),
        new EventoEstoque('2026-11-02', TipoEvento::Entrada, '500'),
        new EventoEstoque('2026-11-03', TipoEvento::Saida, '1200'),
    ]);

    expect((string) $posicao->saldo)->toBe('-200')
        ->and($posicao->negativo())->toBeTrue()
        ->and((string) $posicao->custoMedio)->toBe('0.060000');
});

it('ignora eventos depois da data pedida', function () {
    $posicao = CalculadoraEstoque::processar([
        compraCafe('2026-11-01', '1500', '65.97'),
        compraCafe('2026-11-10', '500', '30.00'),
    ], '2026-11-09');

    expect((string) $posicao->saldo)->toBe('1500')
        ->and((string) $posicao->custoMedio)->toBe('0.043980');
});

it('sem compra o custo médio fica indefinido (custo incompleto)', function () {
    $posicao = CalculadoraEstoque::processar([new EventoEstoque('2026-11-04', TipoEvento::Contagem, '50')]);

    expect($posicao->custoMedio)->toBeNull()
        ->and((string) $posicao->saldo)->toBe('50');
});

it('converte a contagem por embalagem para a unidade base (caso 8.4)', function () {
    // 2 Caixas (400 un) + 37 Sachês soltos = 837 un a 0,0495
    $total = CalculadoraEstoque::quantidadeBase('2', '400')->plus(CalculadoraEstoque::quantidadeBase('37', null));

    expect((string) $total)->toBe('837')
        ->and((string) CalculadoraEstoque::valor($total, '0.049500'))->toBe('41.431500')
        ->and((string) CalculadoraEstoque::valor('-5', '0.049500'))->toBe('0')
        ->and((string) CalculadoraEstoque::valor('10', null))->toBe('0');
});

it('bloqueia contagem negativa e embalagem sem conteúdo', function () {
    expect(fn () => CalculadoraEstoque::quantidadeBase('-1', null))->toThrow(CalculoInvalido::class)
        ->and(fn () => CalculadoraEstoque::quantidadeBase('1', '0'))->toThrow(CalculoInvalido::class);
});

/**
 * Caso 8.5: inventário inicial café 1000 g (43,98) e açúcar 837 un (41,4315);
 * compra de 1500 g de café por 65,97; final café 700 g (30,786) e açúcar 400 un (19,80); faturamento 400,00.
 */
function consumoCaso85(): array
{
    return [
        new DadosConsumoInsumo(1, 'Café', 'g', '1000', '43.980000', '1500', '65.97', '700', '30.786000'),
        new DadosConsumoInsumo(2, 'Açúcar sachê', 'un', '837', '41.431500', '0', '0', '400', '19.800000'),
    ];
}

it('calcula o CMV real entre dois inventários (caso 8.5)', function () {
    $resultado = CalculadoraCmvReal::calcular(consumoCaso85(), '400.00', '0.2300');

    expect((string) $resultado->estoqueInicial)->toBe('85.411500')
        ->and((string) $resultado->compras)->toBe('65.97')
        ->and((string) $resultado->estoqueFinal)->toBe('50.586000')
        ->and((string) $resultado->cmvValor)->toBe('100.795500')
        ->and((string) $resultado->cmvPercentual)->toBe('0.251989')
        ->and((string) $resultado->diferenca)->toBe('0.021989')
        ->and($resultado->linhas[0]->dados->nome)->toBe('Café')
        ->and((string) $resultado->linhas[0]->consumoQuantidade)->toBe('1800')
        ->and((string) $resultado->linhas[0]->consumoValor)->toBe('79.164000')
        ->and((string) $resultado->linhas[1]->consumoValor)->toBe('21.631500');
});

it('avisa insumo não contado e consumo negativo, sem dividir por zero (caso 8.6)', function () {
    $resultado = CalculadoraCmvReal::calcular([
        new DadosConsumoInsumo(1, 'Café', 'g', '1000', '43.98', '1500', '65.97', '0', '0', contadoNoFinal: false),
        new DadosConsumoInsumo(2, 'Copo', 'un', '10', '2.945', '0', '0', '50', '14.725'),
    ], '0');

    expect($resultado->cmvPercentual)->toBeNull()
        ->and($resultado->diferenca)->toBeNull()
        ->and(array_map(fn ($l) => $l->dados->nome, $resultado->naoContadosNoFinal()))->toBe(['Café'])
        ->and(array_map(fn ($l) => $l->dados->nome, $resultado->consumosNegativos()))->toBe(['Copo'])
        ->and((string) $resultado->linhas[1]->consumoQuantidade)->toBe('-40');
});

it('baixa pelas vendas reduz o saldo esperado sem mudar o peso da média ponderada (caso 8.8)', function () {
    // 1500 g → baixa de 150 g (20 cafés × 7,5 g) → compra 500 g por 30,00: média pesa 1500 g físicos, saldo esperado 1850 g
    $eventos = [
        compraCafe('2026-11-01', '1500', '65.97'),
        new EventoEstoque('2026-11-02', TipoEvento::Baixa, '150'),
        compraCafe('2026-11-05', '500', '30.00'),
    ];

    $comBaixa = CalculadoraEstoque::processar($eventos);
    $semBaixa = CalculadoraEstoque::processar([$eventos[0], $eventos[2]]);

    // (1500 × 0,04398 + 30) ÷ 2000 = 0,047985
    expect((string) $comBaixa->saldo)->toBe('1850')
        ->and((string) $comBaixa->custoMedio)->toBe('0.047985')
        ->and((string) $semBaixa->custoMedio)->toBe('0.047985');

    // Inventário de 1700 g no dia 6: ajuste −150 g = desvio em relação às fichas
    $posicao = CalculadoraEstoque::processar([...$eventos, new EventoEstoque('2026-11-06', TipoEvento::Contagem, '1700')]);

    expect((string) $posicao->extrato[array_key_last($posicao->extrato)]->movimento)->toBe('-150');
});
