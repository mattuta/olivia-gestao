@php
    use App\Domain\Indices\SituacaoVencimento;
    use App\Services\ContasPagarService;
    use App\Support\Formato;

    $dia = fn (?string $data) => $data ? date('d/m', strtotime($data)) : 'sem dia';
@endphp

<x-filament-widgets::widget>
    @include('filament.partials.estilos-tabela')

    <x-filament::section :heading="'Contas de '.Formato::mes(today())" description="Visão de caixa: a conta anual entra inteira no mês em que vence.">
        <div class="olv-cards">
            <div class="olv-card"><span>Previsto no mês</span><strong>{{ Formato::moeda($totais['previsto']) }}</strong></div>
            <div class="olv-card"><span>Pago</span><strong class="olv-ok">{{ Formato::moeda($totais['pago']) }}</strong></div>
            <div class="olv-card"><span>A pagar</span><strong>{{ Formato::moeda($totais['aPagar']) }}</strong></div>
            <div class="olv-card"><span>Vencido (todos os meses)</span><strong @class(['olv-acima' => $vencidas !== []])>{{ Formato::moeda(collect($vencidas)->reduce(fn ($soma, $v) => $soma->plus($v->valor), \Brick\Math\BigDecimal::zero())) }}</strong></div>
            <div class="olv-card"><span>Economia com desconto</span><strong class="olv-ok">{{ Formato::moeda($totais['economia']) }}</strong></div>
            <div class="olv-card"><span>Desconto ainda disponível</span><strong>{{ Formato::moeda($totais['descontoDisponivel']) }}</strong></div>
        </div>
    </x-filament::section>

    @foreach (['Vencidas' => $vencidas, 'Próximos 7 dias' => $proximos] as $titulo => $lista)
        @if ($lista !== [] || $titulo === 'Próximos 7 dias')
            <x-filament::section :heading="$titulo" style="margin-top: 16px;">
                @if ($lista === [])
                    Nada vence nos próximos 7 dias.
                @else
                    <div class="olv-rolagem">
                        <table class="olv-tabela">
                            <thead>
                                <tr><th>Conta</th><th>Mês</th><th>Data</th><th>Situação</th><th class="num">Valor</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($lista as $vencimento)
                                    <tr>
                                        <td>{{ $vencimento->dados->conta->nome }}</td>
                                        <td>{{ date('m/Y', strtotime($vencimento->competencia.'-01')) }}</td>
                                        <td>
                                            {{ $dia(ContasPagarService::dataLimite($vencimento)) }}
                                            @if ($vencimento->situacao === SituacaoVencimento::ComDesconto)
                                                <span class="olv-nota">(desconto; vence {{ $dia($vencimento->data) }})</span>
                                            @endif
                                        </td>
                                        <td><x-filament::badge :color="$vencimento->situacao->cor()">{{ $vencimento->situacao->rotulo() }}</x-filament::badge></td>
                                        <td class="num">
                                            {{ Formato::moeda($vencimento->situacao === SituacaoVencimento::ComDesconto ? $vencimento->valorComDesconto : $vencimento->valor) }}
                                        </td>
                                        <td class="num">{{ ($this->pagarAction)(['conta' => $vencimento->dados->id, 'competencia' => $vencimento->competencia]) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endif
    @endforeach

    <x-filament-actions::modals />
</x-filament-widgets::widget>
