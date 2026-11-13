@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section description="Nada é gravado: os custos reais não mudam.">
        <div class="olv-filtros">
            <div>
                <label for="insumo">Insumo</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="insumo" wire:model.live="insumo">
                        <option value="">Selecione…</option>
                        @foreach ($insumos as $id => $nome)
                            <option value="{{ $id }}">{{ $nome }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="variacao">Variação</label>
                <x-filament::input.wrapper suffix="%">
                    <x-filament::input id="variacao" type="number" step="0.1" wire:model.live.debounce.500ms="variacao" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="periodo">Período (para o CMV geral)</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="periodo" wire:model.live="periodo">
                        <option value="">Nenhum</option>
                        @foreach ($periodos as $id => $nome)
                            <option value="{{ $id }}">{{ $nome }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <label style="display: flex; gap: 6px; align-items: center;">
                <x-filament::input.checkbox wire:model.live="somenteAfetados" />
                Só produtos afetados
            </label>
        </div>
    </x-filament::section>

    @if ($erro)
        <x-filament::section>{{ $erro }}</x-filament::section>
    @elseif ($simulacao)
        @if ($simulacao['cmvAtual'])
            <x-filament::section heading="CMV geral do período">
                <div class="olv-cards">
                    <div class="olv-card"><span>Atual</span><strong>{{ $simulacao['cmvAtual']->cmvGeral ? Formato::percentual($simulacao['cmvAtual']->cmvGeral) : '—' }}</strong></div>
                    <div class="olv-card"><span>Simulado</span><strong>{{ $simulacao['cmvSimulado']->cmvGeral ? Formato::percentual($simulacao['cmvSimulado']->cmvGeral) : '—' }}</strong></div>
                    <div class="olv-card"><span>Custo do mix (atual → simulado)</span><strong>{{ Formato::moeda($simulacao['cmvAtual']->custoTotal) }} → {{ Formato::moeda($simulacao['cmvSimulado']->custoTotal) }}</strong></div>
                    <div class="olv-card"><span>Margem total (atual → simulada)</span><strong>{{ Formato::moeda($simulacao['cmvAtual']->margemTotal) }} → {{ Formato::moeda($simulacao['cmvSimulado']->margemTotal) }}</strong></div>
                </div>
            </x-filament::section>
        @endif

        <x-filament::section heading="Impacto nas fichas">
            @if ($simulacao['produtos'] === [])
                Nenhum produto ativo usa este insumo (nem dentro de preparações).
            @else
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead>
                            <tr><th>Produto</th><th class="num">Custo atual</th><th class="num">Custo simulado</th><th class="num">CMV atual</th><th class="num">CMV simulado</th><th class="num">Preço sugerido</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($simulacao['produtos'] as $linha)
                                @php($atual = $linha['atual'])
                                @php($simulado = $linha['simulado'])
                                <tr>
                                    <td>{{ $linha['produto']->nome }}</td>
                                    <td class="num">{{ Formato::moeda($atual->custoUnitario, 4) }}</td>
                                    <td class="num">{{ Formato::moeda($simulado->custoUnitario, 4) }}</td>
                                    <td class="num">{{ $atual->cmvPercentual ? Formato::percentual($atual->cmvPercentual) : '—' }}</td>
                                    <td class="num">{{ $simulado->cmvPercentual ? Formato::percentual($simulado->cmvPercentual) : '—' }}</td>
                                    <td class="num">{{ $simulado->precoSugerido ? Formato::moeda($simulado->precoSugerido) : '—' }}</td>
                                    <td class="{{ $simulado->status->value === 'acima_do_alvo' ? 'olv-acima' : 'olv-ok' }}">{{ $simulado->status->rotulo() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
