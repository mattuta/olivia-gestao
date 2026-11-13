@php
    use App\Support\Formato;

    $coresClasse = ['A' => '#16a34a', 'B' => '#d97706', 'C' => '#dc2626'];
    $coresQuadrante = ['estrela' => '#16a34a', 'burro_de_carga' => '#d97706', 'quebra_cabeca' => '#2563eb', 'abacaxi' => '#dc2626'];
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section description="Usa as quantidades do período e o custo/preço de hoje. Margem = preço − custo − taxas de venda.">
        <div class="olv-filtros">
            <div>
                <label for="periodo">Período de venda</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="periodo" wire:model.live="periodo">
                        <option value="">Selecione…</option>
                        @foreach ($periodos as $id => $nome)
                            <option value="{{ $id }}">{{ $nome }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>
    </x-filament::section>

    @if ($abc === [])
        <x-filament::section>Escolha um período com vendas lançadas.</x-filament::section>
    @else
        <x-filament::section heading="Matriz de engenharia de cardápio"
            description="Popular = vendeu pelo menos {{ Formato::percentual($matriz->limitePopularidade) }} das unidades (70% da média). Margem alta = margem unitária ≥ {{ Formato::moeda($matriz->margemMedia) }} (média ponderada).">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px;">
                @foreach ($quadrantes as $valor => $quadrante)
                    <div style="border: 1px solid rgba(127, 127, 127, .25); border-left: 4px solid {{ $coresQuadrante[$valor] }}; border-radius: 8px; padding: 10px 12px;">
                        <div style="font-weight: 700;">{{ $quadrante['classificacao']->rotulo() }} ({{ $quadrante['itens']->count() }})</div>
                        <div class="olv-nota" style="margin-bottom: 6px;">{{ $quadrante['classificacao']->descricao() }}</div>
                        @forelse ($quadrante['itens'] as $item)
                            <div style="font-size: 14px; display: flex; justify-content: space-between; gap: 8px;">
                                <span>{{ $item->nome }}</span>
                                <span class="olv-nota">{{ Formato::quantidade($item->quantidade) }} un · {{ Formato::moeda($item->margemUnitaria) }}/un</span>
                            </div>
                        @empty
                            <div class="olv-nota">—</div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Curva ABC por margem" description="A = até 80% da margem total acumulada; B = até 95%; C = o resto (e quem dá margem zero ou negativa).">
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Classe</th><th>Produto</th><th class="num">Vendidos</th><th class="num">Margem total</th><th class="num">Participação</th><th class="num">Acumulada</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($abc as $linha)
                            <tr>
                                <td style="font-weight: 700; color: {{ $coresClasse[$linha->classe] }};">{{ $linha->classe }}</td>
                                <td>{{ $linha->nome }}</td>
                                <td class="num">{{ Formato::quantidade($linha->quantidade) }}</td>
                                <td class="num">{{ Formato::moeda($linha->margemTotal) }}</td>
                                <td class="num">{{ Formato::percentual($linha->participacao) }}</td>
                                <td class="num">{{ Formato::percentual($linha->acumulada) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
