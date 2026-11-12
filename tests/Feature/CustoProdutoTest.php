<?php

use App\Domain\Custos\StatusCmv;
use App\Models\Compra;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Services\CustoFichaService;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

function cafe100(): Produto
{
    return Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
}

it('semeia o café coado 100 ml batendo com a planilha (caso 3.1)', function () {
    $this->seed(FichasSeeder::class); // idempotente

    $produto = cafe100();
    $resultado = app(CustoFichaService::class)->calcularProduto($produto);

    expect(Produto::count())->toBe(1)
        ->and($produto->componentes()->count())->toBe(5)
        ->and($produto->custosAdicionais()->count())->toBe(1)
        ->and($produto->custo_unitario)->toBe('0.775850')
        ->and($produto->cmv_percentual)->toBe('0.2387')
        ->and($produto->status_cmv)->toBe(StatusCmv::Ok)
        ->and($produto->custo_incompleto)->toBeTrue()
        ->and((string) $resultado->margemContribuicao)->toBe('2.474150')
        ->and($resultado->itensSemCusto)->toBe(['Palito para café']);
});

it('usa a taxa de venda configurada só na margem (caso 3.2)', function () {
    Configuracao::definir(Configuracao::TAXAS_VENDA_PERCENTUAL, '0.03');

    $resultado = app(CustoFichaService::class)->calcularProduto(cafe100());

    expect((string) $resultado->margemContribuicao)->toBe('2.376650')
        ->and(cafe100()->cmv_percentual)->toBe('0.2387');
});

it('recalcula o produto em cascata quando o café sobe (caso 3.3)', function () {
    $cafe = Insumo::query()->where('nome', 'Café Estrada Real')->firstOrFail();

    $compra = Compra::query()->create(['data' => now()->addDay()->toDateString()]);
    $compra->itens()->create([
        'insumo_id' => $cafe->id,
        'embalagem_id' => $cafe->embalagens()->first()->id,
        'qtd_embalagens' => '1',
        'preco_total' => '30.00',
    ]);

    $produto = cafe100();

    expect(Preparacao::query()->firstWhere('nome', 'Café coado (lote)')->custo_lote)->toBe('9.000000')
        ->and($produto->custo_unitario)->toBe('0.896000')
        ->and($produto->cmv_percentual)->toBe('0.2757')
        ->and($produto->status_cmv)->toBe(StatusCmv::AcimaDoAlvo);
});

it('recalcula ao mudar preço, custo adicional ou componente', function () {
    $produto = cafe100();

    $produto->update(['preco_venda' => '2.50']);
    expect(cafe100()->status_cmv)->toBe(StatusCmv::AcimaDoAlvo);

    $produto->update(['preco_venda' => '3.25']);
    $produto->custosAdicionais()->first()->update(['valor' => '0.10']);
    expect(cafe100()->custo_unitario)->toBe('0.825850');

    $produto->componentes()->where('item_type', 'insumo')->get()->each->delete();
    expect(cafe100()->custo_unitario)->toBe('0.429850')
        ->and(cafe100()->custo_incompleto)->toBeFalse();
});

it('fecha o custo incompleto quando o palito ganha conteúdo e compra', function () {
    $palito = Insumo::query()->where('nome', 'Palito para café')->firstOrFail();
    $pacote = $palito->embalagens()->first();
    $pacote->update(['quantidade_contida' => '500']);

    $compra = Compra::query()->create(['data' => now()->toDateString()]);
    $compra->itens()->create(['insumo_id' => $palito->id, 'embalagem_id' => $pacote->id, 'qtd_embalagens' => '1', 'preco_total' => '17.40']);

    // + 0,0348 do palito
    expect(cafe100()->custo_unitario)->toBe('0.810650')
        ->and(cafe100()->custo_incompleto)->toBeFalse();
});

it('impede excluir a preparação usada no produto e exclui produto com componentes', function () {
    expect(fn () => Preparacao::query()->firstWhere('nome', 'Café coado (lote)')->delete())
        ->toThrow(LogicException::class);

    cafe100()->delete();

    expect(Produto::count())->toBe(0)
        ->and(Preparacao::query()->firstWhere('nome', 'Café coado (lote)')->emUso())->toBeFalse();
});
