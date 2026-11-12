<?php

use App\Domain\Custos\DadosComponente;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\ResultadoFicha;
use App\Domain\Custos\TipoItem;
use App\Domain\Custos\Unidade;
use App\Events\CustoPreparacaoAlterado;
use App\Models\Compra;
use App\Models\Insumo;
use App\Models\Preparacao;
use App\Services\CustoFichaService;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

function loteCafeCoado(): Preparacao
{
    return Preparacao::query()->where('nome', 'Café coado (lote)')->firstOrFail();
}

function insumoNome(string $nome): Insumo
{
    return Insumo::query()->where('nome', $nome)->firstOrFail();
}

it('semeia o café coado com o custo do caso 2.1', function () {
    $this->seed(FichasSeeder::class); // idempotente

    $lote = loteCafeCoado();

    expect(Preparacao::count())->toBe(1)
        ->and($lote->componentes()->count())->toBe(1)
        ->and($lote->custo_lote)->toBe('6.597000')
        ->and($lote->custo_unitario_base)->toBe('0.0032985000')
        ->and($lote->custo_incompleto)->toBeFalse();
});

it('recalcula a preparação quando o custo do café muda (cascata do caso 3.3)', function () {
    Event::fake([CustoPreparacaoAlterado::class]);
    $cafe = insumoNome('Café Estrada Real');

    $compra = Compra::query()->create(['data' => now()->addDay()->toDateString()]);
    $compra->itens()->create([
        'insumo_id' => $cafe->id,
        'embalagem_id' => $cafe->embalagens()->first()->id,
        'qtd_embalagens' => '1',
        'preco_total' => '30.00',
    ]);

    $lote = loteCafeCoado();

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.060000')
        ->and($lote->custo_lote)->toBe('9.000000')
        ->and($lote->custo_unitario_base)->toBe('0.0045000000');

    Event::assertDispatched(CustoPreparacaoAlterado::class);
});

it('recalcula em cascata a preparação que usa outra preparação', function () {
    $bebida = Preparacao::query()->create(['nome' => 'Garrafa de café', 'rendimento_qtd' => '10', 'rendimento_unidade' => 'un']);
    $bebida->componentes()->create(['item_type' => 'preparacao', 'item_id' => loteCafeCoado()->id, 'quantidade' => '1', 'unidade' => 'l']);
    $bebida->componentes()->create(['item_type' => 'insumo', 'item_id' => insumoNome('Copo de papel')->id, 'quantidade' => '10', 'unidade' => 'un']);

    // 1 l de café (3,2985) + 10 copos (2,945) = 6,2435
    expect($bebida->fresh()->custo_lote)->toBe('6.243500');

    loteCafeCoado()->update(['rendimento_qtd' => '1']);

    // agora 1 l = lote inteiro (6,597) + 2,945
    expect($bebida->fresh()->custo_lote)->toBe('9.542000');
});

it('marca custo incompleto quando usa insumo sem custo', function () {
    $kit = Preparacao::query()->create(['nome' => 'Kit', 'rendimento_qtd' => '1', 'rendimento_unidade' => 'un']);
    $kit->componentes()->create(['item_type' => 'insumo', 'item_id' => insumoNome('Palito para café')->id, 'quantidade' => '1', 'unidade' => 'un']);

    expect($kit->fresh()->custo_incompleto)->toBeTrue()
        ->and($kit->fresh()->custo_lote)->toBe('0.000000');
});

it('simula ciclo de sub-receitas sem gravar (caso 2.2)', function () {
    $lote = loteCafeCoado();
    $outra = Preparacao::query()->create(['nome' => 'Outra', 'rendimento_qtd' => '1', 'rendimento_unidade' => 'l']);
    $outra->componentes()->create(['item_type' => 'preparacao', 'item_id' => $lote->id, 'quantidade' => '1', 'unidade' => 'l']);

    $resultado = app(CustoFichaService::class)->simular(new DadosPreparacao($lote->id, $lote->nome, '2', Unidade::L, [
        new DadosComponente(TipoItem::Preparacao, $outra->id, '1', Unidade::L),
    ]));

    expect($resultado)->toBeString()->toContain('ciclo de sub-receitas')
        ->and(loteCafeCoado()->custo_lote)->toBe('6.597000');
});

it('simula uma linha isolada', function () {
    $linha = app(CustoFichaService::class)->simularLinha(
        new DadosComponente(TipoItem::Preparacao, loteCafeCoado()->id, '100', Unidade::Ml),
    );

    expect((string) $linha->custoLinha)->toBe('0.329850');
});

it('simula uma preparação nova', function () {
    $resultado = app(CustoFichaService::class)->simular(new DadosPreparacao('nova', 'Nova', '1', Unidade::L, [
        new DadosComponente(TipoItem::Insumo, insumoNome('Café Estrada Real')->id, '75', Unidade::G),
    ]));

    expect($resultado)->toBeInstanceOf(ResultadoFicha::class)
        ->and((string) $resultado->custoLote)->toBe('3.298500');
});

it('não exclui preparação ou insumo usados em ficha', function () {
    $outra = Preparacao::query()->create(['nome' => 'Outra', 'rendimento_qtd' => '1', 'rendimento_unidade' => 'l']);
    $outra->componentes()->create(['item_type' => 'preparacao', 'item_id' => loteCafeCoado()->id, 'quantidade' => '1', 'unidade' => 'l']);

    expect(fn () => loteCafeCoado()->delete())->toThrow(LogicException::class, 'usada em outra ficha')
        ->and(fn () => insumoNome('Café Estrada Real')->delete())->toThrow(LogicException::class, 'usado em fichas');

    $outra->delete();

    expect(Preparacao::count())->toBe(1)
        ->and(loteCafeCoado()->usos()->where('dono_type', 'preparacao')->count())->toBe(0); // segue usado pelo produto
});

it('recalcula preparações pelo comando', function () {
    Preparacao::query()->update(['custo_lote' => 0, 'custo_unitario_base' => 0]);

    $this->artisan('custos:recalcular')->assertSuccessful();

    expect(loteCafeCoado()->custo_lote)->toBe('6.597000');
});
