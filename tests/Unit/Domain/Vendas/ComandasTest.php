<?php

use App\Domain\Vendas\Comandas;
use App\Domain\Vendas\SetorPreparo;

/** Café (1) no barista, pão de queijo (2) na cozinha, água (3) sai pronta. */
$setores = [1 => SetorPreparo::Barista, 2 => SetorPreparo::Cozinha, 3 => SetorPreparo::Nenhum];

$produto = fn (int $id, string $qtd, ?string $obs = null) => ['produto_id' => $id, 'combo' => null, 'quantidade' => $qtd, 'composicao' => [], 'observacao' => $obs];

it('separa o pedido em cozinha e barista, nessa ordem, sem o que sai pronto', function () use ($setores, $produto) {
    $comandas = Comandas::separar([$produto(1, '2', 'sem açúcar'), $produto(3, '1'), $produto(2, '3')], $setores);

    expect(array_keys($comandas))->toBe(['cozinha', 'barista'])
        ->and($comandas['cozinha'])->toBe([['quantidade' => '3.000', 'produto_id' => 2, 'combo' => null, 'observacao' => null]])
        ->and($comandas['barista'])->toBe([['quantidade' => '2.000', 'produto_id' => 1, 'combo' => null, 'observacao' => 'sem açúcar']]);
});

it('abre o combo nos produtos, cada um no seu setor, com a observação do combo', function () use ($setores) {
    $combo = ['produto_id' => null, 'combo' => 'Café com pão', 'quantidade' => '2', 'composicao' => [2 => '2', 1 => '1'], 'observacao' => 'para viagem'];

    expect(Comandas::separar([$combo], $setores))->toBe([
        'cozinha' => [['quantidade' => '4.000', 'produto_id' => 2, 'combo' => 'Café com pão', 'observacao' => 'para viagem']],
        'barista' => [['quantidade' => '2.000', 'produto_id' => 1, 'combo' => 'Café com pão', 'observacao' => 'para viagem']],
    ]);
});

it('avulso não vai para comanda; produto fora do mapa vai para a cozinha; nada a preparar dá vazio', function () use ($setores, $produto) {
    $avulso = ['produto_id' => null, 'combo' => null, 'quantidade' => '1', 'composicao' => [], 'observacao' => null];

    expect(Comandas::separar([$avulso, $produto(3, '1')], $setores))->toBe([])
        ->and(array_keys(Comandas::separar([$produto(99, '1')], $setores)))->toBe(['cozinha']);
});
