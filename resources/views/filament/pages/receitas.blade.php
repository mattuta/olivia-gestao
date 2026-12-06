@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <div style="display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); align-items: start;">
        <x-filament::section heading="Fichas">
            @foreach ($produtos as $categoria => $lista)
                <div class="olv-nota" style="margin-top: 8px; font-weight: 600;">{{ $categoria }}</div>
                @foreach ($lista as $produto)
                    <div><x-filament::link tag="button" wire:click="abrir('produto:{{ $produto->id }}')">{{ $produto->nome }}</x-filament::link></div>
                @endforeach
            @endforeach

            @if ($preparacoes->isNotEmpty())
                <div class="olv-nota" style="margin-top: 12px; font-weight: 600;">Preparações (lotes)</div>
                @foreach ($preparacoes as $preparacao)
                    <div><x-filament::link tag="button" wire:click="abrir('preparacao:{{ $preparacao->id }}')">{{ $preparacao->nome }}</x-filament::link></div>
                @endforeach
            @endif
        </x-filament::section>

        <x-filament::section
            :heading="$aberta?->nome ?? 'Escolha uma ficha'"
            :description="$aberta ? collect([($tipo === 'produto'
                ? collect([$aberta->porcao_descricao ? 'Porção: '.$aberta->porcao_descricao : null, Formato::quantidade($aberta->rendimento) !== '1' ? 'Rende '.Formato::quantidade($aberta->rendimento).' unidades' : null])->filter()->join(' · ')
                : 'Lote rende '.Formato::quantidade($aberta->rendimento_qtd).' '.$aberta->rendimento_unidade->value),
                $aberta->validade_dias !== null ? 'Validade: '.$aberta->validade_dias.($aberta->validade_dias === 1 ? ' dia' : ' dias') : null])->filter()->join(' · ') : null">
            @if ($aberta)
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead>
                            <tr><th>Ingrediente</th><th class="num">Quantidade</th><th>Observação</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($linhas as $linha)
                                <tr>
                                    <td>
                                        @if ($linha['preparacao'])
                                            <x-filament::link tag="button" wire:click="abrir('{{ $linha['preparacao'] }}')">{{ $linha['nome'] }}</x-filament::link>
                                        @else
                                            {{ $linha['nome'] }}
                                        @endif
                                    </td>
                                    <td class="num">{{ $linha['quantidade'] }}@if ($linha['fc']) <span class="olv-nota">(FC {{ $linha['fc'] }})</span>@endif</td>
                                    <td>{{ $linha['observacao'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($aberta->descricao ?? null)
                    <p style="margin-top: 12px;">{{ $aberta->descricao }}</p>
                @endif

                <h3 style="font-weight: 600; margin-top: 16px;">Modo de preparo</h3>
                <div style="white-space: pre-line; margin-top: 4px;">{{ $aberta->modo_preparo ?: 'Não informado.' }}</div>
            @else
                Escolha um produto ou uma preparação na lista.
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
