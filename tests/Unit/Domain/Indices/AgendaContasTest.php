<?php

use App\Domain\Indices\AgendaContas;
use App\Domain\Indices\DadosContaFixa;
use App\Domain\Indices\DadosPagamentoConta;
use App\Domain\Indices\DadosVencimentoConta;
use App\Domain\Indices\Recorrencia;
use App\Domain\Indices\SituacaoVencimento;
use App\Domain\Indices\Vencimento;

function contaAgenda(int $id, string $nome, string $valor, ?int $dia, Recorrencia $recorrencia = Recorrencia::Mensal, string $inicio = '2026-11-01', ?string $fim = null, ?int $mes = null, ?int $diaDesconto = null, ?string $comDesconto = null, string $categoria = 'Ocupação'): DadosVencimentoConta
{
    return new DadosVencimentoConta(
        $id,
        new DadosContaFixa($nome, $categoria, $valor, $recorrencia, new DateTimeImmutable($inicio), $fim ? new DateTimeImmutable($fim) : null),
        $dia,
        $mes,
        $diaDesconto,
        $comDesconto,
    );
}

/** Aluguel 1000 dia 10 (até dez/2026); internet 120 dia 5, 110 até dia 3; alvará anual 600 em março dia 31; contador 300 sem dia; reforma eventual 2000 em 20/12. */
function contasAgenda(): array
{
    return [
        contaAgenda(1, 'Aluguel', '1000.00', 10, fim: '2026-12-31'),
        contaAgenda(2, 'Internet', '120.00', 5, diaDesconto: 3, comDesconto: '110.00', categoria: 'Utilidades'),
        contaAgenda(3, 'Alvará', '600.00', 31, Recorrencia::Anual, mes: 3, categoria: 'Impostos'),
        contaAgenda(4, 'Contador', '300.00', null, categoria: 'Serviços'),
        contaAgenda(5, 'Reforma', '2000.00', 20, Recorrencia::Eventual, inicio: '2026-12-15', categoria: 'Manutenção'),
    ];
}

function resumoAgenda(array $vencimentos): array
{
    return array_map(fn (Vencimento $v) => [$v->dados->conta->nome, $v->data, $v->situacao], $vencimentos);
}

it('monta o mês com desconto disponível, a vencer e sem dia (caso 11.1)', function () {
    $mes = AgendaContas::doMes(contasAgenda(), [], '2026-11', '2026-11-03');
    $totais = AgendaContas::totais($mes);

    expect(resumoAgenda($mes))->toBe([
        ['Internet', '2026-11-05', SituacaoVencimento::ComDesconto],
        ['Aluguel', '2026-11-10', SituacaoVencimento::AVencer],
        ['Contador', null, SituacaoVencimento::SemDia],
    ])
        ->and($mes[0]->dataDesconto)->toBe('2026-11-03')
        ->and((string) $mes[0]->valorNaData('2026-11-03'))->toBe('110.00')
        ->and((string) $mes[0]->valorNaData('2026-11-04'))->toBe('120.00')
        ->and((string) $totais['previsto'])->toBe('1420.00')
        ->and((string) $totais['aPagar'])->toBe('1420.00')
        ->and((string) $totais['descontoDisponivel'])->toBe('10.00');
});

it('registra pagamento com desconto, vence hoje e vencida (caso 11.2)', function () {
    $pagamentos = [new DadosPagamentoConta(2, '2026-11', '2026-11-03', '110.00')];

    $dia10 = AgendaContas::doMes(contasAgenda(), $pagamentos, '2026-11', '2026-11-10');
    $dia11 = AgendaContas::doMes(contasAgenda(), $pagamentos, '2026-11', '2026-11-11');
    $semPagar = AgendaContas::doMes(contasAgenda(), [], '2026-11', '2026-11-04');
    $totais = AgendaContas::totais($dia11);

    expect($dia10[0]->situacao)->toBe(SituacaoVencimento::Paga)
        ->and((string) $dia10[0]->economia())->toBe('10.00')
        ->and($dia10[1]->situacao)->toBe(SituacaoVencimento::VenceHoje)
        ->and($dia11[1]->situacao)->toBe(SituacaoVencimento::Vencida)
        ->and($semPagar[0]->situacao)->toBe(SituacaoVencimento::AVencer)
        ->and((string) $totais['previsto'])->toBe('1420.00')
        ->and((string) $totais['pago'])->toBe('110.00')
        ->and((string) $totais['aPagar'])->toBe('1300.00')
        ->and((string) $totais['vencido'])->toBe('1000.00')
        ->and((string) $totais['economia'])->toBe('10.00')
        ->and((string) $totais['descontoDisponivel'])->toBe('0');
});

it('trata anual, eventual, fim de vigência e dia que não existe no mês (caso 11.3)', function () {
    $contas = [...contasAgenda(), contaAgenda(6, 'Seguro', '90.00', 31)];

    $dezembro = AgendaContas::doMes($contas, [], '2026-12', '2026-12-01');
    $fevereiro = AgendaContas::doMes($contas, [], '2027-02', '2027-02-01');
    $marco = AgendaContas::doMes($contas, [], '2027-03', '2027-03-01');

    expect(array_column(resumoAgenda($dezembro), 0))->toBe(['Internet', 'Aluguel', 'Reforma', 'Seguro', 'Contador'])
        ->and(array_column(resumoAgenda($fevereiro), 1))->toBe(['2027-02-05', '2027-02-28', null])
        ->and(array_column(resumoAgenda($marco), 0))->toBe(['Internet', 'Alvará', 'Seguro', 'Contador'])
        ->and($marco[1]->data)->toBe('2027-03-31')
        ->and(array_map('strval', AgendaContas::porCategoria($dezembro)))->toBe([
            'Manutenção' => '2000.00', 'Ocupação' => '1090.00', 'Serviços' => '300.00', 'Utilidades' => '120.00',
        ]);
});
