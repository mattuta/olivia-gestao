@php
    use App\Domain\Estoque\TipoEvento;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section heading="Estoque hoje" :description="'Valorizado pelo custo vigente ('.$politica->rotulo().').'">
        <div class="olv-cards">
            <div class="olv-card"><span>Valor em estoque</span><strong>{{ Formato::moeda($total) }}</strong></div>
            <div class="olv-card"><span>Insumos com saldo negativo</span><strong @class(['olv-acima' => $negativos])>{{ count($negativos) }}</strong></div>
            <div class="olv-card"><span>Insumos nunca inventariados</span><strong>{{ $semContagem }}</strong></div>
        </div>
        <p class="olv-nota">
            Saldo esperado = último inventário fechado + compras + entradas − saídas avulsas − <strong>baixa pelas vendas</strong> desde então.
            A baixa explode as fichas dos produtos vendidos nos fechamentos do dia (mais as sobras descartadas ou consumidas) até os insumos.
            Dia sem vendas por produto lançadas não baixa nada; a diferença aparece como ajuste no próximo inventário.
        </p>
        @if ($fichasComErro)
            <p class="olv-nota olv-acima">Fichas que não puderam ser explodidas (sem baixa): {{ implode(' · ', $fichasComErro) }}.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Por insumo">
        <div class="olv-rolagem">
            <table class="olv-tabela">
                <thead>
                    <tr><th>Insumo</th><th>Último inventário</th><th class="num">Saldo</th><th class="num">Custo</th><th class="num">Valor</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($saldos as $linha)
                        @php($unidade = $linha['insumo']->unidade_base->value)
                        <tr>
                            <td>{{ $linha['insumo']->nome }}</td>
                            <td>{{ $linha['posicao']->ultimaContagem ? \Illuminate\Support\Carbon::parse($linha['posicao']->ultimaContagem)->format('d/m/Y') : '—' }}</td>
                            <td @class(['num', 'olv-acima' => $linha['posicao']->negativo()])>{{ Formato::quantidade($linha['posicao']->saldo) }} {{ $unidade }}</td>
                            <td class="num">{{ $linha['insumo']->custoIncompleto() ? 'sem custo' : Formato::moeda($linha['insumo']->custo_unitario_atual, 6).'/'.$unidade }}</td>
                            <td class="num">{{ Formato::moeda($linha['valor']) }}</td>
                            <td><x-filament::link tag="button" wire:click="$set('insumo', '{{ $linha['insumo']->id }}')">Extrato</x-filament::link></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    @if ($insumoAtual)
        <x-filament::section :heading="'Extrato — '.$insumoAtual->nome" description="Mais recente primeiro. No inventário, o movimento é o ajuste (contado − saldo esperado): negativo = sumiu mais do que as fichas previam.">
            @if ($extrato === [])
                Nenhum movimento.
            @else
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead>
                            <tr><th>Data</th><th>Tipo</th><th>Descrição</th><th class="num">Movimento</th><th class="num">Saldo</th>@if ($politica === \App\Domain\Custos\PoliticaCusto::MediaPonderada)<th class="num">Custo médio</th>@endif</tr>
                        </thead>
                        <tbody>
                            @foreach ($extrato as $linha)
                                <tr>
                                    <td>{{ \Illuminate\Support\Carbon::parse($linha->evento->data)->format('d/m/Y') }}</td>
                                    <td>{{ $linha->evento->tipo->rotulo() }}</td>
                                    <td>{{ $linha->evento->descricao }}@if ($linha->evento->tipo === TipoEvento::Compra) · {{ Formato::moeda($linha->evento->valor) }}@endif</td>
                                    <td @class(['num', 'olv-acima' => $linha->movimento->isNegative()])>{{ $linha->movimento->isPositive() ? '+' : '' }}{{ Formato::quantidade($linha->movimento) }}</td>
                                    <td class="num">{{ Formato::quantidade($linha->saldo) }} {{ $insumoAtual->unidade_base->value }}</td>
                                    @if ($politica === \App\Domain\Custos\PoliticaCusto::MediaPonderada)
                                        <td class="num">{{ $linha->custoMedio ? Formato::moeda($linha->custoMedio, 6) : '—' }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
