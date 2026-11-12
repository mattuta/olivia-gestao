<?php

use App\Domain\Custos\CalculoInvalido;
use App\Domain\Custos\DadosEmbalagem;
use App\Domain\Custos\Unidade;
use App\Events\CustoInsumoAlterado;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Services\CustoInsumoService;
use Database\Seeders\InsumosSeeder;
use Illuminate\Support\Facades\Event;

function insumo(string $nome, string $unidadeBase = 'un'): Insumo
{
    return Insumo::query()->create([
        'nome' => $nome,
        'categoria_insumo_id' => CategoriaInsumo::query()->firstOrCreate(['nome' => 'Ingrediente'])->id,
        'unidade_base' => $unidadeBase,
    ]);
}

function comprar(Insumo $insumo, Embalagem $embalagem, string $qtd, string $preco, string $data = '2026-11-01'): Compra
{
    $compra = Compra::query()->create(['data' => $data]);
    $compra->itens()->create([
        'insumo_id' => $insumo->id,
        'embalagem_id' => $embalagem->id,
        'qtd_embalagens' => $qtd,
        'preco_total' => $preco,
    ]);

    return $compra;
}

function acucar(): array
{
    $insumo = insumo('Açúcar sachê');
    $sache = $insumo->embalagens()->create(['nome' => 'Sachê', 'quantidade_contida' => '1', 'unidade_contida' => 'un']);
    $caixa = $insumo->embalagens()->create(['nome' => 'Caixa', 'quantidade_contida' => '400', 'embalagem_filha_id' => $sache->id, 'padrao_compra' => true]);

    return [$insumo, $sache, $caixa];
}

it('grava o conteúdo base das embalagens ao salvar', function () {
    [, , $caixa] = acucar();

    expect($caixa->fresh()->conteudo_base)->toBe('400.000')
        ->and($caixa->fraseConferencia())->toBe('1 Caixa = 400 Sachês = 400 un');
});

it('recalcula a embalagem mãe quando a filha muda', function () {
    $insumo = insumo('Guardanapo');
    $pacote = $insumo->embalagens()->create(['nome' => 'Pacote', 'quantidade_contida' => '50', 'unidade_contida' => 'un']);
    $fardo = $insumo->embalagens()->create(['nome' => 'Fardo', 'quantidade_contida' => '10', 'embalagem_filha_id' => $pacote->id]);

    expect($fardo->fresh()->conteudo_base)->toBe('500.000');

    $pacote->update(['quantidade_contida' => '100']);

    expect($fardo->fresh()->conteudo_base)->toBe('1000.000');
});

it('calcula o item e atualiza o custo do insumo ao registrar compra (caso 1.2)', function () {
    [$insumo, , $caixa] = acucar();

    $item = comprar($insumo, $caixa, '2', '39.60')->itens()->first();

    expect($item->conteudo_base_snapshot)->toBe('400.000')
        ->and($item->quantidade_total_base)->toBe('800.000')
        ->and($item->custo_unitario_base)->toBe('0.049500')
        ->and($insumo->fresh()->custo_unitario_atual)->toBe('0.049500')
        ->and($insumo->fresh()->custoIncompleto())->toBeFalse();
});

it('não altera compra antiga quando a embalagem é editada (caso 1.10)', function () {
    [$insumo, , $caixa] = acucar();
    $compra = comprar($insumo, $caixa, '2', '39.60');

    $caixa->update(['quantidade_contida' => '500']);
    $compra->itens()->first()->update(['preco_total' => '39.60']);

    $item = $compra->itens()->first();

    expect($caixa->fresh()->conteudo_base)->toBe('500.000')
        ->and($item->quantidade_total_base)->toBe('800.000')
        ->and($item->custo_unitario_base)->toBe('0.049500')
        ->and($insumo->fresh()->custo_unitario_atual)->toBe('0.049500');
});

it('deixa insumo sem compra com custo incompleto (caso 1.6)', function () {
    $palito = insumo('Palito');
    $palito->embalagens()->create(['nome' => 'Pacote', 'quantidade_contida' => null, 'unidade_contida' => 'un']);

    expect($palito->fresh()->custoIncompleto())->toBeTrue()
        ->and($palito->embalagens()->first()->pendente())->toBeTrue();
});

it('bloqueia compra com embalagem sem conteúdo (caso 1.11)', function () {
    $palito = insumo('Palito');
    $pacote = $palito->embalagens()->create(['nome' => 'Pacote', 'unidade_contida' => 'un']);

    comprar($palito, $pacote, '1', '17.40');
})->throws(CalculoInvalido::class, 'embalagem sem conteúdo');

it('bloqueia compra com quantidade zero (caso 1.7)', function () {
    [$insumo, , $caixa] = acucar();

    comprar($insumo, $caixa, '0', '39.60');
})->throws(CalculoInvalido::class);

it('usa a última compra e recalcula ao excluir', function () {
    $cafe = insumo('Café', 'g');
    $pacote = $cafe->embalagens()->create(['nome' => 'Pacote', 'quantidade_contida' => '500', 'unidade_contida' => 'g']);

    comprar($cafe, $pacote, '3', '65.97', '2026-10-01');
    $nova = comprar($cafe, $pacote, '1', '30.00', '2026-11-01');

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.060000');

    $nova->delete();

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.043980');
});

it('recalcula quando a data da compra muda', function () {
    $cafe = insumo('Café', 'g');
    $pacote = $cafe->embalagens()->create(['nome' => 'Pacote', 'quantidade_contida' => '500', 'unidade_contida' => 'g']);

    $antiga = comprar($cafe, $pacote, '3', '65.97', '2026-10-01');
    comprar($cafe, $pacote, '1', '30.00', '2026-11-01');

    $antiga->update(['data' => '2026-11-10']);

    expect($cafe->fresh()->custo_unitario_atual)->toBe('0.043980');
});

it('avisa a cascata quando o custo do insumo muda', function () {
    Event::fake([CustoInsumoAlterado::class]);
    [$insumo, , $caixa] = acucar();

    comprar($insumo, $caixa, '2', '39.60');

    Event::assertDispatched(CustoInsumoAlterado::class, fn ($evento) => $evento->insumo->is($insumo));
});

it('não exclui embalagem em uso', function () {
    [$insumo, $sache, $caixa] = acucar();
    comprar($insumo, $caixa, '2', '39.60');

    expect($caixa->emUso())->toBeTrue()
        ->and($sache->emUso())->toBeTrue();

    $caixa->delete();
})->throws(LogicException::class, 'em uso');

it('valida ciclo ao editar embalagem (caso 1.12)', function () {
    [$insumo, $sache, $caixa] = acucar();

    $erro = app(CustoInsumoService::class)->validarEmbalagem(
        $insumo,
        new DadosEmbalagem($sache->id, 'Sachê', '1', filhaId: $caixa->id),
    );

    expect($erro)->toContain('ciclo de embalagens');
});

it('valida unidade incompatível com o insumo', function () {
    $cafe = insumo('Café', 'g');

    $erro = app(CustoInsumoService::class)->validarEmbalagem($cafe, new DadosEmbalagem('nova', 'Garrafa', '1', Unidade::L));

    expect($erro)->toContain('unidade incompatível');
});

it('semeia os dados reais da planilha com os custos esperados', function () {
    $this->seed(InsumosSeeder::class);
    $this->seed(InsumosSeeder::class); // idempotente

    $custo = fn (string $nome) => Insumo::query()->firstWhere('nome', $nome)->custo_unitario_atual;

    expect(Insumo::count())->toBe(6)
        ->and(Compra::count())->toBe(1)
        ->and($custo('Café Estrada Real'))->toBe('0.043980')
        ->and($custo('Açúcar cristal branco sachê 5g'))->toBe('0.049500')
        ->and($custo('Copo de papel'))->toBe('0.294500')
        ->and($custo('Guardanapo papel 24x22 folha simples'))->toBe('0.052000')
        ->and($custo('Polvilho doce'))->toBe('0.006090')
        ->and($custo('Palito para café'))->toBeNull();
});

it('recalcula todos os custos pelo comando', function () {
    $this->seed(InsumosSeeder::class);
    Insumo::query()->update(['custo_unitario_atual' => null]);

    $this->artisan('custos:recalcular')->assertSuccessful();

    expect(Insumo::firstWhere('nome', 'Café Estrada Real')->custo_unitario_atual)->toBe('0.043980');
});
