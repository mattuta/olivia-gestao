@php
    use App\Filament\Resources\Compras\CompraResource;
    use App\Support\Formato;

    [$fator, $rotulo] = $unidade;
@endphp

<x-filament-widgets::widget>
    @include('filament.partials.estilos-tabela')

    <x-filament::section
        heading="Histórico de compras"
        :description="'Custo de cada compra por '.$rotulo.' e a variação sobre a compra anterior. Alerta de alta acima de '.Formato::percentual($limite).' (Configuração financeira).'">
        @if ($historico === [])
            Nenhuma compra registrada: o insumo entra como R$ 0 nas fichas (custo incompleto).
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Compra</th>
                            <th>Fornecedor</th>
                            <th>Embalagens</th>
                            <th class="num">Preço total</th>
                            <th class="num">R$/{{ $rotulo }}</th>
                            <th class="num">Variação</th>
                            @if ($historico[0]['media'])
                                <th class="num">Médio (estoque)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($historico as $linha)
                            @php($ponto = $linha['ponto'])
                            <tr>
                                <td>{{ date('d/m/Y', strtotime($ponto->data)) }}</td>
                                <td><x-filament::link :href="CompraResource::getUrl('edit', ['record' => $ponto->compraId])">nº {{ $ponto->compraId }}</x-filament::link></td>
                                <td>{{ $linha['fornecedor'] ?? '—' }}</td>
                                <td>{{ $linha['embalagens'] }}</td>
                                <td class="num">{{ Formato::moeda($ponto->precoTotal) }}</td>
                                <td class="num">{{ Formato::moeda($ponto->custoUnitario->multipliedBy($fator), $fator === 1 ? 4 : 2) }}</td>
                                <td @class(['num', 'olv-acima' => $ponto->altaAcimaDe($limite), 'olv-ok' => $ponto->variacao?->isNegative()])>
                                    {{ $ponto->variacao === null ? '—' : ($ponto->variacao->isPositive() ? '+' : '').Formato::percentual($ponto->variacao) }}
                                </td>
                                @if ($historico[0]['media'])
                                    <td class="num">{{ $linha['media'] ? Formato::moeda($linha['media']->multipliedBy($fator), $fator === 1 ? 4 : 2) : '—' }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
