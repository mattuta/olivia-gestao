<?php

use App\Models\Insumo;
use App\Models\PeriodoVenda;
use App\Models\Produto;
use App\Services\CmvGeralService;
use Brick\Math\RoundingMode;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);

    // Produto teste do caso 4.1: custo fixo 1,50 (só custo adicional), preço 5,00
    $this->teste = Produto::query()->create(['nome' => 'Produto teste', 'preco_venda' => '5.00', 'cmv_alvo' => '0.30']);
    $this->teste->custosAdicionais()->create(['descricao' => 'Custo fixo', 'valor' => '1.50']);

    $this->cafe = Produto::query()->where('nome', 'Café coado 100 ml')->firstOrFail();
    $this->periodo = PeriodoVenda::query()->create(['nome' => 'Novembro/2026', 'data_inicio' => '2026-11-01', 'data_fim' => '2026-11-30']);
});

it('calcula o CMV geral do período (caso 4.1)', function () {
    $this->periodo->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '100']);
    $this->periodo->vendas()->create(['produto_id' => $this->teste->id, 'quantidade' => '50']);

    $r = app(CmvGeralService::class)->doPeriodo($this->periodo);

    expect((string) $r->custoTotal)->toBe('152.585000')
        ->and($r->faturamentoTotal->isEqualTo('575'))->toBeTrue()
        ->and((string) $r->cmvGeral->toScale(4, RoundingMode::HalfUp))->toBe('0.2654');
});

it('calcula a média simples do cardápio', function () {
    // café 0,2387 e teste 0,3000
    expect((string) app(CmvGeralService::class)->mediaCardapio()->toScale(4, RoundingMode::HalfUp))->toBe('0.2694');
});

it('importa vendas de CSV, somando repetidos e listando erros', function () {
    $this->periodo->vendas()->create(['produto_id' => $this->teste->id, 'quantidade' => '7']);

    $resultado = app(CmvGeralService::class)->importarCsv($this->periodo, "produto;quantidade\ncafé coado 100 ml;60\nCafé coado 100 ml;40\nPão de queijo;10\nProduto teste;50\n");

    $vendas = $this->periodo->vendas()->pluck('quantidade', 'produto_id');

    expect($resultado['importados'])->toBe(2)
        ->and($resultado['erros'])->toBe(['Linha 4: produto "Pão de queijo" não encontrado.'])
        ->and($vendas[$this->cafe->id])->toBe('100.000')
        ->and($vendas[$this->teste->id])->toBe('50.000');
});

it('apaga os lançamentos atuais antes de importar, se pedido', function () {
    $this->periodo->vendas()->create(['produto_id' => $this->teste->id, 'quantidade' => '7']);

    app(CmvGeralService::class)->importarCsv($this->periodo, 'Café coado 100 ml;100', apagarAtuais: true);

    expect($this->periodo->vendas()->count())->toBe(1);
});

it('simula variação de insumo nos produtos e no CMV geral, sem gravar', function () {
    $this->periodo->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '100']);
    $this->periodo->vendas()->create(['produto_id' => $this->teste->id, 'quantidade' => '50']);
    $cafeInsumo = Insumo::query()->where('nome', 'Café Estrada Real')->firstOrFail();

    // café +100%: porção 0,32985 → 0,6597; custo 1,105700
    $simulacao = app(CmvGeralService::class)->simular($cafeInsumo->id, '1', $this->periodo);
    $linhaCafe = $simulacao['produtos'][$this->cafe->id];

    expect((string) $linhaCafe['atual']->custoUnitario)->toBe('0.775850')
        ->and((string) $linhaCafe['simulado']->custoUnitario)->toBe('1.105700')
        ->and($linhaCafe['simulado']->status->value)->toBe('acima_do_alvo')
        ->and((string) $simulacao['produtos'][$this->teste->id]['simulado']->custoUnitario)->toBe('1.500000')
        // 110,57 + 75 = 185,57 ÷ 575
        ->and((string) $simulacao['cmvSimulado']->custoTotal)->toBe('185.570000')
        ->and((string) $simulacao['cmvAtual']->cmvGeral->toScale(4, RoundingMode::HalfUp))->toBe('0.2654')
        ->and($cafeInsumo->fresh()->custo_unitario_atual)->toBe('0.043980')
        ->and($this->cafe->fresh()->custo_unitario)->toBe('0.775850');
});

it('não exclui produto com vendas lançadas', function () {
    $this->periodo->vendas()->create(['produto_id' => $this->cafe->id, 'quantidade' => '1']);

    $this->cafe->delete();
})->throws(LogicException::class, 'vendas lançadas');
