<?php

use App\Domain\Estoque\MotivoMovimento;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Configuracao;
use App\Models\Embalagem;
use App\Models\FechamentoDiario;
use App\Models\Insumo;
use App\Models\Inventario;
use App\Models\MovimentoEstoque;
use App\Services\CustoInsumoService;
use App\Services\EstoqueService;

function insumoEstoque(string $nome, string $unidadeBase, string $embalagem, string $quantidade, string $unidade): array
{
    $insumo = Insumo::query()->create([
        'nome' => $nome,
        'categoria_insumo_id' => CategoriaInsumo::query()->firstOrCreate(['nome' => 'Ingrediente'])->id,
        'unidade_base' => $unidadeBase,
    ]);

    return [$insumo, $insumo->embalagens()->create(['nome' => $embalagem, 'quantidade_contida' => $quantidade, 'unidade_contida' => $unidade])];
}

function comprarEstoque(Insumo $insumo, Embalagem $embalagem, string $qtd, string $preco, string $data): void
{
    Compra::query()->create(['data' => $data])->itens()->create([
        'insumo_id' => $insumo->id,
        'embalagem_id' => $embalagem->id,
        'qtd_embalagens' => $qtd,
        'preco_total' => $preco,
    ]);
}

/** @param  list<array{0: Insumo, 1: ?Embalagem, 2: string}>  $contagens */
function inventarioFechado(string $data, array $contagens): Inventario
{
    $inventario = Inventario::query()->create(['data' => $data]);

    foreach ($contagens as [$insumo, $embalagem, $quantidade]) {
        $inventario->itens()->create(['insumo_id' => $insumo->id, 'embalagem_id' => $embalagem?->id, 'quantidade' => $quantidade]);
    }

    app(EstoqueService::class)->fechar($inventario);

    return $inventario->fresh();
}

function cafeEAcucar(): array
{
    [$cafe, $pacote] = insumoEstoque('Café', 'g', 'Pacote', '500', 'g');
    [$acucar, $sache] = insumoEstoque('Açúcar sachê', 'un', 'Sachê', '1', 'un');
    $caixa = $acucar->embalagens()->create(['nome' => 'Caixa', 'quantidade_contida' => '400', 'embalagem_filha_id' => $sache->id]);

    return compact('cafe', 'pacote', 'acucar', 'sache', 'caixa');
}

it('conta por embalagem e mantém o snapshot quando a embalagem muda (caso 8.4)', function () {
    ['acucar' => $acucar, 'sache' => $sache, 'caixa' => $caixa] = cafeEAcucar();
    comprarEstoque($acucar, $caixa, '2', '39.60', '2026-11-01');

    $inventario = inventarioFechado('2026-11-02', [[$acucar, $caixa, '2'], [$acucar, $sache, '37']]);
    $caixa->update(['quantidade_contida' => '500']);

    $totais = app(EstoqueService::class)->totaisInventario($inventario);

    expect((string) $totais[$acucar->id]['quantidade'])->toBe('837.000')
        ->and($totais[$acucar->id]['custo'])->toBe('0.049500')
        ->and((string) $totais[$acucar->id]['valor'])->toBe('41.431500');
});

it('grava ao fechar o custo da data do inventário e soma ao saldo as compras seguintes', function () {
    ['cafe' => $cafe, 'pacote' => $pacote] = cafeEAcucar();
    comprarEstoque($cafe, $pacote, '3', '65.97', '2026-11-01');
    comprarEstoque($cafe, $pacote, '1', '30.00', '2026-11-05');

    $inventario = inventarioFechado('2026-11-03', [[$cafe, null, '200']]);

    $posicao = app(EstoqueService::class)->posicao($cafe);

    expect($inventario->itens()->value('custo_unitario_base'))->toBe('0.043980')
        ->and((string) $posicao->saldo)->toBe('700')
        ->and($posicao->ultimaContagem)->toBe('2026-11-03')
        ->and($cafe->fresh()->custo_unitario_atual)->toBe('0.060000');
});

it('inventário em contagem não entra no saldo', function () {
    ['cafe' => $cafe, 'pacote' => $pacote] = cafeEAcucar();
    comprarEstoque($cafe, $pacote, '3', '65.97', '2026-11-01');

    Inventario::query()->create(['data' => '2026-11-03'])->itens()->create(['insumo_id' => $cafe->id, 'quantidade' => '200']);

    expect((string) app(EstoqueService::class)->posicao($cafe)->saldo)->toBe('1500');
});

it('inventário fechado não pode ser alterado nem excluído até reabrir', function () {
    ['cafe' => $cafe, 'pacote' => $pacote] = cafeEAcucar();
    comprarEstoque($cafe, $pacote, '1', '30.00', '2026-11-01');
    $inventario = inventarioFechado('2026-11-03', [[$cafe, null, '200']]);

    expect(fn () => $inventario->itens()->first()->update(['quantidade' => '300']))->toThrow(LogicException::class, 'reabra')
        ->and(fn () => $inventario->itens()->create(['insumo_id' => $cafe->id, 'quantidade' => '1']))->toThrow(LogicException::class, 'reabra')
        ->and(fn () => $inventario->delete())->toThrow(LogicException::class, 'reabra');

    app(EstoqueService::class)->reabrir($inventario);
    $inventario->itens()->first()->update(['quantidade' => '300']);

    expect($inventario->fresh()->fechado())->toBeFalse()
        ->and($inventario->itens()->value('custo_unitario_base'))->toBeNull()
        ->and((string) app(EstoqueService::class)->posicao($cafe)->saldo)->toBe('500');
});

it('não fecha inventário vazio', function () {
    app(EstoqueService::class)->fechar(Inventario::query()->create(['data' => '2026-11-03']));
})->throws(LogicException::class, 'pelo menos um insumo');

it('usa a média ponderada como custo do insumo quando a política muda (casos 8.1 e 8.2)', function () {
    ['cafe' => $cafe, 'pacote' => $pacote] = cafeEAcucar();
    comprarEstoque($cafe, $pacote, '3', '65.97', '2026-11-01');
    MovimentoEstoque::query()->create(['insumo_id' => $cafe->id, 'data' => '2026-11-03', 'tipo' => 'saida', 'quantidade' => '500', 'motivo' => MotivoMovimento::Perda]);
    comprarEstoque($cafe, $pacote, '1', '30.00', '2026-11-05');

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.060000');

    Configuracao::definir(Configuracao::POLITICA_CUSTO, 'media_ponderada');
    app(CustoInsumoService::class)->recalcularTudo();

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.049320');

    // Trocar a saída por uma contagem de 200 g no dia 4: (200 × 0,04398 + 30) ÷ 700
    MovimentoEstoque::query()->first()->delete();
    inventarioFechado('2026-11-04', [[$cafe, null, '200']]);

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.055423');
});

it('calcula o CMV real entre dois inventários com o faturamento dos fechamentos (caso 8.5)', function () {
    ['cafe' => $cafe, 'pacote' => $pacote, 'acucar' => $acucar, 'sache' => $sache, 'caixa' => $caixa] = cafeEAcucar();
    comprarEstoque($cafe, $pacote, '3', '65.97', '2026-10-20');
    comprarEstoque($acucar, $caixa, '2', '39.60', '2026-10-20');

    $inicial = inventarioFechado('2026-10-31', [[$cafe, null, '1000'], [$acucar, $caixa, '2'], [$acucar, $sache, '37']]);
    comprarEstoque($cafe, $pacote, '3', '65.97', '2026-11-05');
    $final = inventarioFechado('2026-11-30', [[$cafe, null, '700'], [$acucar, $caixa, '1']]);

    FechamentoDiario::query()->create(['data' => '2026-10-31', 'faturamento_total' => '999.00']); // dia do inventário inicial: fora
    FechamentoDiario::query()->create(['data' => '2026-11-05', 'faturamento_total' => '150.00']);
    FechamentoDiario::query()->create(['data' => '2026-11-30', 'faturamento_total' => '250.00']);

    ['resultado' => $resultado, 'teorico' => $teorico, 'fechamentos' => $fechamentos] = app(EstoqueService::class)->cmvReal($inicial, $final);

    expect((string) $resultado->estoqueInicial)->toBe('85.411500')
        ->and((string) $resultado->compras)->toBe('65.97')
        ->and((string) $resultado->estoqueFinal)->toBe('50.586000')
        ->and((string) $resultado->cmvValor)->toBe('100.795500')
        ->and((string) $resultado->faturamento)->toBe('400.00')
        ->and((string) $resultado->cmvPercentual)->toBe('0.251989')
        ->and($teorico)->toBeNull()
        ->and($fechamentos)->toBe(2);
});

it('exige inventários fechados e em ordem para o CMV real', function () {
    ['cafe' => $cafe, 'pacote' => $pacote] = cafeEAcucar();
    comprarEstoque($cafe, $pacote, '1', '30.00', '2026-11-01');
    $a = inventarioFechado('2026-11-02', [[$cafe, null, '100']]);
    $b = inventarioFechado('2026-11-03', [[$cafe, null, '50']]);

    expect(fn () => app(EstoqueService::class)->cmvReal($b, $a))->toThrow(LogicException::class, 'anterior');
});

it('bloqueia excluir insumo com movimento e embalagem usada em inventário', function () {
    ['cafe' => $cafe, 'acucar' => $acucar, 'caixa' => $caixa] = cafeEAcucar();
    MovimentoEstoque::query()->create(['insumo_id' => $cafe->id, 'data' => '2026-11-03', 'tipo' => 'entrada', 'quantidade' => '10', 'motivo' => MotivoMovimento::Outro]);
    Inventario::query()->create(['data' => '2026-11-03'])->itens()->create(['insumo_id' => $acucar->id, 'embalagem_id' => $caixa->id, 'quantidade' => '1']);

    expect(fn () => $cafe->delete())->toThrow(LogicException::class, 'estoque')
        ->and(fn () => $caixa->delete())->toThrow(LogicException::class, 'em uso');
});
