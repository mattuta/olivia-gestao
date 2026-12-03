<?php

use App\Domain\Vendas\ConsolidadorDia;
use App\Domain\Vendas\StatusVenda;
use App\Models\Caixa;
use App\Models\CaixaMovimento;
use App\Models\Combo;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Models\Produto;
use App\Models\RegistroAtividade;
use App\Models\User;
use App\Models\Venda;
use App\Support\Perfil;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));

    $this->cafe = Produto::create(['nome' => 'Café coado 100 ml', 'preco_venda' => '3.25', 'cmv_alvo' => '0.25']);
    $this->pao = Produto::create(['nome' => 'Pão de queijo', 'preco_venda' => '4.00', 'cmv_alvo' => '0.30']);
    $this->dinheiro = MeioPagamento::create(['nome' => 'Dinheiro']);
    $this->pix = MeioPagamento::create(['nome' => 'Pix']);
    $this->credito = MeioPagamento::create(['nome' => 'Crédito']);
    Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, (string) $this->dinheiro->id);

    $this->combo = Combo::create(['nome' => 'Café com pão de queijo', 'preco_venda' => '10.00', 'cmv_alvo' => '0.3000']);
    $this->caixa = Caixa::create(['aberto_em' => '2026-12-02 07:00', 'fundo_troco' => '100.00']);
});

/** Venda gravada direto nas tabelas (a tela e o serviço vêm nas próximas etapas). */
function vendaPdv(object $teste, array $itens, array $pagamentos, string $total, StatusVenda $status = StatusVenda::Paga): Venda
{
    static $numero = 0;

    $venda = Venda::create(['caixa_id' => $teste->caixa->id, 'numero' => ++$numero, 'status' => $status, 'subtotal' => $total, 'total' => $total]);

    foreach ($itens as $ordem => $item) {
        $venda->itens()->create($item + ['ordem' => $ordem, 'desconto' => '0']);
    }

    foreach ($pagamentos as $pagamento) {
        $venda->pagamentos()->create($pagamento);
    }

    return $venda;
}

it('vem desligado por padrão', function () {
    expect(Configuracao::pdvAtivo())->toBeFalse()
        ->and(Configuracao::valor(Configuracao::PDV_DESCONTO_MAX_COLABORADOR))->toBe('0.10');

    Configuracao::definir(Configuracao::PDV_ATIVO, '1');

    expect(Configuracao::pdvAtivo())->toBeTrue();
});

it('consolida as vendas gravadas como no caso 19.7, com o combo pela composição gravada', function () {
    $cafe = ['produto_id' => $this->cafe->id, 'quantidade' => '1', 'preco_unitario' => '3.25', 'valor' => '3.25'];
    $paes = ['produto_id' => $this->pao->id, 'quantidade' => '2', 'preco_unitario' => '4.00', 'valor' => '8.00'];

    vendaPdv($this, [$cafe, $paes], [['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '11.25', 'valor_recebido' => '20.00']], '11.25');
    vendaPdv($this, [$cafe, $paes], [
        ['meio_pagamento_id' => $this->pix->id, 'valor' => '5.00'],
        ['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '6.25', 'valor_recebido' => '10.00'],
    ], '11.25');
    vendaPdv($this, [[
        'combo_id' => $this->combo->id, 'quantidade' => '1', 'preco_unitario' => '10.00', 'valor' => '10.00', 'custo_unitario' => '2.375900',
        'composicao' => [['produto_id' => $this->pao->id, 'quantidade' => '2'], ['produto_id' => $this->cafe->id, 'quantidade' => '1']],
    ]], [['meio_pagamento_id' => $this->credito->id, 'valor' => '10.00']], '10.00');
    vendaPdv($this, [['produto_id' => $this->pao->id, 'quantidade' => '1', 'preco_unitario' => '4.00', 'desconto' => '4.00', 'valor' => '0.00']], [], '0.00');
    vendaPdv($this, [$cafe], [['meio_pagamento_id' => $this->pix->id, 'valor' => '3.25']], '3.25', StatusVenda::Cancelada);

    // mudar o combo depois não muda o consolidado
    $this->combo->itens()->create(['produto_id' => $this->cafe->id, 'quantidade' => '3', 'ordem' => 1]);

    $vendas = $this->caixa->vendas()->with(['itens.produto', 'itens.combo', 'pagamentos'])->get();
    $dia = ConsolidadorDia::consolidar($vendas->map(fn (Venda $venda) => $venda->paraDadosDia())->all());

    expect(array_map('strval', $dia->pagamentos))->toBe([$this->dinheiro->id => '17.50', $this->pix->id => '5.00', $this->credito->id => '10.00'])
        ->and((string) $dia->faturamento)->toBe('32.50')
        ->and($dia->numVendas)->toBe(3)
        ->and(array_map('strval', $dia->vendas))->toBe([$this->cafe->id => '3.000', $this->pao->id => '7.000']);
});

it('confere o caixa pelo meio dinheiro configurado (19.6)', function () {
    vendaPdv($this, [['produto_id' => $this->cafe->id, 'quantidade' => '1', 'preco_unitario' => '11.25', 'valor' => '11.25']],
        [['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '11.25', 'valor_recebido' => '20.00']], '11.25');
    vendaPdv($this, [['produto_id' => $this->cafe->id, 'quantidade' => '1', 'preco_unitario' => '11.25', 'valor' => '11.25']],
        [['meio_pagamento_id' => $this->pix->id, 'valor' => '5.00'], ['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '6.25', 'valor_recebido' => '10.00']], '11.25');
    vendaPdv($this, [['produto_id' => $this->cafe->id, 'quantidade' => '1', 'preco_unitario' => '9.00', 'valor' => '9.00']],
        [['meio_pagamento_id' => $this->dinheiro->id, 'valor' => '9.00']], '9.00', StatusVenda::Cancelada);
    $this->caixa->movimentos()->create(['tipo' => CaixaMovimento::SUPRIMENTO, 'valor' => '50.00']);
    $this->caixa->movimentos()->create(['tipo' => CaixaMovimento::SANGRIA, 'valor' => '80.00']);

    $conferencia = $this->caixa->conferencia('87.00');

    expect((string) $conferencia->esperado)->toBe('87.50')
        ->and((string) $conferencia->diferenca)->toBe('-0.50')
        ->and(Caixa::aberto()?->is($this->caixa))->toBeTrue();
});

it('produto e combo vendidos no PDV não podem ser excluídos', function () {
    vendaPdv($this, [
        ['produto_id' => $this->pao->id, 'quantidade' => '1', 'preco_unitario' => '4.00', 'valor' => '4.00'],
        ['combo_id' => $this->combo->id, 'quantidade' => '1', 'preco_unitario' => '10.00', 'valor' => '10.00', 'composicao' => []],
    ], [['meio_pagamento_id' => $this->pix->id, 'valor' => '14.00']], '14.00');

    expect(fn () => $this->pao->delete())->toThrow(LogicException::class, 'tem vendas lançadas')
        ->and(fn () => $this->combo->delete())->toThrow(LogicException::class, 'tem vendas no PDV');

    // sem venda, continua podendo excluir como antes
    expect($this->cafe->delete())->toBeTrue();
});

it('registra a abertura do caixa, a sangria e a venda no registro de ações', function () {
    $this->caixa->movimentos()->create(['tipo' => CaixaMovimento::SANGRIA, 'valor' => '20.00']);
    vendaPdv($this, [['produto_id' => $this->cafe->id, 'quantidade' => '1', 'preco_unitario' => '3.25', 'valor' => '3.25']],
        [['meio_pagamento_id' => $this->pix->id, 'valor' => '3.25']], '3.25');

    expect(RegistroAtividade::query()->where('acao', 'criou')->pluck('descricao')->implode(' | '))
        ->toContain('Caixa de 02/12/2026 07:00')
        ->toContain('Sangria do caixa')
        ->toContain('Venda nº');
});
