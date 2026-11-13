<?php

use App\Domain\Indices\SituacaoVencimento;
use App\Filament\Resources\ContasFixas\Pages\ManageContasFixas;
use App\Filament\Resources\ContasFixas\Widgets\ContasPorCategoriaChart;
use App\Filament\Resources\ContasFixas\Widgets\ContasPrevistoPagoChart;
use App\Filament\Resources\ContasFixas\Widgets\ResumoContasWidget;
use App\Filament\Resources\PagamentosContas\Pages\ManagePagamentosContas;
use App\Filament\Widgets\AlertasWidget;
use App\Models\ContaFixa;
use App\Models\PagamentoConta;
use App\Models\User;
use App\Services\ContasPagarService;
use Filament\Actions\CreateAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-11-03 09:00');
    $this->actingAs(User::factory()->create());
});

function contaComVencimento(array $dados = []): ContaFixa
{
    return ContaFixa::query()->create([
        'nome' => 'Internet', 'categoria' => 'Utilidades', 'valor' => '120.00', 'recorrencia' => 'mensal',
        'vigencia_inicio' => '2026-10-01', 'dia_vencimento' => 5, 'dia_desconto' => 3, 'valor_com_desconto' => '110.00',
        ...$dados,
    ]);
}

it('cadastra vencimento e desconto, validando o desconto', function () {
    Livewire::test(ManageContasFixas::class)
        ->callAction(CreateAction::class, data: [
            'nome' => 'Aluguel', 'categoria' => 'Ocupação', 'valor' => '1000', 'recorrencia' => 'mensal', 'vigencia_inicio' => '2026-11-01',
            'dia_vencimento' => 10, 'dia_desconto' => 5, 'valor_com_desconto' => '950',
        ])
        ->assertHasNoActionErrors();

    expect(ContaFixa::firstWhere('nome', 'Aluguel'))
        ->dia_vencimento->toBe(10)
        ->dia_desconto->toBe(5)
        ->valor_com_desconto->toBe('950.00');

    Livewire::test(ManageContasFixas::class)
        ->callAction(CreateAction::class, data: [
            'nome' => 'Luz', 'valor' => '300', 'recorrencia' => 'mensal', 'vigencia_inicio' => '2026-11-01',
            'dia_vencimento' => 10, 'dia_desconto' => 12, 'valor_com_desconto' => '310',
        ])
        ->assertHasActionErrors(['dia_desconto', 'valor_com_desconto']);
});

it('paga com desconto pela tabela e mostra a economia no painel', function () {
    $internet = contaComVencimento();

    Livewire::test(ManageContasFixas::class)
        ->mountTableAction('pagar', $internet)
        ->assertTableActionDataSet(['competencia' => '2026-10', 'valor' => '120.00'])
        ->setTableActionData(['competencia' => '2026-11'])
        ->assertTableActionDataSet(['valor' => '110.00'])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors()
        ->assertNotified('Pagamento de Internet registrado');

    $pagamento = PagamentoConta::sole();

    expect($pagamento->competencia)->toBe('2026-11')
        ->and($pagamento->valor)->toBe('110.00')
        ->and(app(ContasPagarService::class)->vencimento($internet, '2026-11')->situacao)->toBe(SituacaoVencimento::Paga);

    Livewire::test(ResumoContasWidget::class)
        ->assertSee('R$ 10,00') // economia
        ->assertSee('Vencidas'); // outubro ficou sem pagar
});

it('paga a conta vencida pelo painel', function () {
    contaComVencimento();

    Livewire::test(ResumoContasWidget::class)
        ->assertSee('Internet')
        ->callAction('pagar', data: ['competencia' => '2026-10', 'data' => '2026-11-03', 'valor' => '120'], arguments: ['conta' => ContaFixa::sole()->id, 'competencia' => '2026-10'])
        ->assertDispatched('contas-atualizadas');

    expect(PagamentoConta::sole()->competencia)->toBe('2026-10')
        ->and(app(ContasPagarService::class)->vencidas())->toBe([]);
});

it('alerta no início desconto acabando e conta vencida', function () {
    contaComVencimento();

    Livewire::test(AlertasWidget::class)
        ->assertSee('1 conta(s) vencida(s) sem pagamento: Internet.')
        ->assertSee('Desconto de Internet acaba hoje (R$ 110,00 em vez de R$ 120,00).');
});

it('mostra os gráficos, a lista de pagamentos e não exclui conta com pagamento', function () {
    $internet = contaComVencimento();
    app(ContasPagarService::class)->pagar($internet, '2026-11', '2026-11-03', '110.00');

    Livewire::test(ContasPorCategoriaChart::class)->assertOk();
    Livewire::test(ContasPrevistoPagoChart::class)->assertOk();
    Livewire::test(ManageContasFixas::class)
        ->assertOk()
        ->assertSee('paga')
        ->assertTableActionHidden('delete', $internet);
    Livewire::test(ManagePagamentosContas::class)
        ->assertOk()
        ->assertSee('economia R$ 10,00')
        ->callTableAction('delete', PagamentoConta::sole());

    expect(PagamentoConta::count())->toBe(0)
        ->and(fn () => app(ContasPagarService::class)->pagar($internet, '11/2026', '2026-11-03', '1'))->toThrow(InvalidArgumentException::class);
});
