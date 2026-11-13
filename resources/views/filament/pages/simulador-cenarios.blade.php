@php
    use App\Support\Formato;

    $moeda = fn ($v) => $v === null ? '—' : Formato::moeda($v);
    $linhas = $cenario ? [
        ['Custos fixos', $moeda($atual->resultado->custosFixos), $moeda($cenario->resultado->custosFixos)],
        ['CMV', Formato::percentual($atual->parametros->cmv), Formato::percentual($cenario->parametros->cmv)],
        ['Margem de contribuição', Formato::percentual($atual->resultado->mc), Formato::percentual($cenario->resultado->mc)],
        ['Ponto de equilíbrio (mês)', $atual->resultado->pontoEquilibrio ? $moeda($atual->resultado->pontoEquilibrio) : 'impossível', $cenario->resultado->pontoEquilibrio ? $moeda($cenario->resultado->pontoEquilibrio) : 'impossível'],
        ['Lucro desejado', $moeda($atual->parametros->lucroDesejado), $moeda($cenario->parametros->lucroDesejado)],
        ['Meta do mês', $moeda($atual->resultado->metaMes), $moeda($cenario->resultado->metaMes)],
        ['Dias abertos', $atual->parametros->diasAbertos, $cenario->parametros->diasAbertos],
        ['Meta do dia (média)', $moeda($atual->resultado->metaDia), $moeda($cenario->resultado->metaDia)],
        ['Dia mínimo (empate)', $moeda($atual->resultado->pontoEquilibrioDia), $moeda($cenario->resultado->pontoEquilibrioDia)],
        ['Ticket médio', $moeda($atual->parametros->ticketMedio), $moeda($cenario->parametros->ticketMedio)],
        ['Clientes por dia', $atual->resultado->clientesDia ?? '—', $cenario->resultado->clientesDia ?? '—'],
        ['Custo fixo por dia aberto', $moeda($atual->resultado->custoFixoPorDia), $moeda($cenario->resultado->custoFixoPorDia)],
    ] : [];
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section description="Nada é gravado. Preço +10% divide o CMV por 1,1 e aumenta o ticket médio em 10%.">
        <div class="olv-filtros">
            <div>
                <label for="mes">Mês</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="mes" type="month" wire:model.live="mes" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="ajusteFixos">Custos fixos a mais</label>
                <x-filament::input.wrapper prefix="R$">
                    <x-filament::input id="ajusteFixos" type="number" step="0.01" placeholder="ex.: 200" wire:model.live.debounce.500ms="ajusteFixos" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="variacaoPreco">Preços</label>
                <x-filament::input.wrapper suffix="%">
                    <x-filament::input id="variacaoPreco" type="number" step="0.1" placeholder="ex.: 10" wire:model.live.debounce.500ms="variacaoPreco" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="cmv">CMV</label>
                <x-filament::input.wrapper suffix="%">
                    <x-filament::input id="cmv" type="number" step="0.1" placeholder="atual" wire:model.live.debounce.500ms="cmv" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="lucroDesejado">Lucro desejado</label>
                <x-filament::input.wrapper prefix="R$">
                    <x-filament::input id="lucroDesejado" type="number" step="0.01" placeholder="atual" wire:model.live.debounce.500ms="lucroDesejado" />
                </x-filament::input.wrapper>
            </div>
        </div>
        <div class="olv-filtros" style="margin-top: 12px;">
            <span style="font-size: 13px; font-weight: 500;">Dias abertos:</span>
            @foreach ([1, 2, 3, 4, 5, 6, 0] as $dia)
                <label style="display: flex; gap: 6px; align-items: center; font-weight: 400;">
                    <x-filament::input.checkbox wire:model.live="dias" value="{{ $dia }}" />
                    {{ $nomesDias[$dia] }}
                </label>
            @endforeach
        </div>
    </x-filament::section>

    @if ($erro)
        <x-filament::section><span class="olv-acima">{{ $erro }}</span></x-filament::section>
    @else
        <x-filament::section>
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead><tr><th></th><th class="num">Atual</th><th class="num">Cenário</th></tr></thead>
                    <tbody>
                        @foreach ($linhas as [$rotulo, $valorAtual, $valorCenario])
                            <tr>
                                <td>{{ $rotulo }}</td>
                                <td class="num">{{ $valorAtual }}</td>
                                <td class="num" @if ((string) $valorAtual !== (string) $valorCenario) style="font-weight: 700;" @endif>{{ $valorCenario }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
