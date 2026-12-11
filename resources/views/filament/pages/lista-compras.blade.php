@php
    use App\Filament\Pages\ListaCompras;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')
    <style>
        .olv-lista-compras .comprar { font-weight: 700; }
        .olv-lista-compras .zero { opacity: .55; }
        .olv-qtd { width: 90px; text-align: right; }
        .olv-cabecalho-impressao { display: none; }
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, .olv-nao-imprimir { display: none !important; }
            .fi-main, .fi-page { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            .olv-cabecalho-impressao { display: block; font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        }
    </style>

    <div class="olv-nao-imprimir">
        <x-filament::section>
            <div class="olv-filtros">
                <div>
                    <label for="dias">Comprar para quantos dias</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="dias" type="number" min="1" max="90" wire:model.live.debounce.500ms="dias" />
                    </x-filament::input.wrapper>
                </div>
                <label style="display: flex; gap: 6px; align-items: center; margin: 0 0 8px;">
                    <x-filament::input.checkbox wire:model.live="descontarEstoque" />
                    Descontar o estoque
                </label>
                <x-filament::button color="gray" size="sm" wire:click="sugerir" icon="heroicon-o-arrow-path">Refazer pela média</x-filament::button>
                <x-filament::button color="gray" size="sm" wire:click="zerar" icon="heroicon-o-x-mark">Zerar tudo</x-filament::button>
            </div>
            <p class="olv-nota" style="margin-top: 8px;">
                @if ($fechamentos > 0)
                    Quantidades pela média de {{ $fechamentos }} fechamento(s) dos últimos {{ \App\Services\ListaComprasService::HISTORICO_DIAS }} dias (vendido + sobras descartadas ou consumidas) × {{ $dias }} dias, para cima. Corrija à mão o que quiser (encomenda, evento, produto novo).
                @else
                    Sem fechamentos nos últimos {{ \App\Services\ListaComprasService::HISTORICO_DIAS }} dias: digite quanto vai vender de cada produto.
                @endif
                @if ($descontarEstoque)
                    O estoque descontado é o saldo esperado de hoje (Estoque → Saldo); só é confiável com inventário recente.
                @endif
            </p>
        </x-filament::section>

        <x-filament::section heading="Quanto vai vender" collapsible collapsed>
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead><tr><th>Produto</th><th>Categoria</th><th class="num">Quantidade</th></tr></thead>
                    <tbody>
                        @foreach ($produtos as $produto)
                            <tr wire:key="qtd-{{ $produto->id }}">
                                <td>{{ $produto->nome }}@if ($produto->porcao_descricao) <span class="olv-nota">{{ $produto->porcao_descricao }}</span>@endif</td>
                                <td>{{ $produto->categoria ?? '—' }}</td>
                                <td class="num">
                                    <input type="number" min="0" step="1" class="olv-qtd fi-input" wire:model.live.debounce.600ms="quantidades.{{ $produto->id }}" aria-label="Quantidade de {{ $produto->nome }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <div class="olv-cabecalho-impressao">Lista de compras — {{ today()->format('d/m/Y') }} ({{ $dias }} dias)</div>

        <div class="olv-nao-imprimir" style="display: flex; gap: 8px; margin-bottom: 12px;" x-data="{ copiado: false }">
            <x-filament::button size="sm" icon="heroicon-o-printer" x-on:click="window.print()">Imprimir</x-filament::button>
            <x-filament::button size="sm" color="gray" icon="heroicon-o-clipboard-document"
                x-on:click="navigator.clipboard.writeText($refs.texto.value).then(() => { copiado = true; setTimeout(() => copiado = false, 2000) })">
                <span x-text="copiado ? 'Copiado!' : 'Copiar como texto'">Copiar como texto</span>
            </x-filament::button>
            <textarea x-ref="texto" hidden readonly>{{ $texto }}</textarea>
        </div>

        @foreach ($lista['erros'] as $erro)
            <p class="olv-acima" style="font-size: 13px;">Ficha fora da lista: {{ $erro }}</p>
        @endforeach

        @if ($lista['grupos']->isEmpty())
            Nada a comprar: todas as quantidades estão em zero.
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela olv-lista-compras">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th class="num">Precisa</th>
                            @if ($descontarEstoque)<th class="num">Em estoque</th>@endif
                            <th>Comprar</th>
                            <th class="num">Sobra</th>
                            @if ($dono)<th class="num">Custo estimado</th>@endif
                        </tr>
                    </thead>
                    @foreach ($lista['grupos'] as $categoria => $itens)
                        <tbody>
                            <tr><th colspan="6" style="padding-top: 14px;">{{ $categoria }}</th></tr>
                            @foreach ($itens as $item)
                                @php($l = $item['linha'])
                                @php($unidade = $item['insumo']->unidade_base->value)
                                <tr @class(['zero' => ! $l->aComprar->isPositive()])>
                                    <td>{{ $item['insumo']->nome }}@if ($item['marca']) <span class="olv-nota">{{ $item['marca'] }}</span>@endif</td>
                                    <td class="num">{{ Formato::quantidade($l->necessario) }} {{ $unidade }}</td>
                                    @if ($descontarEstoque)<td class="num">{{ Formato::quantidade($l->saldo) }} {{ $unidade }}</td>@endif
                                    <td class="comprar">
                                        @if ($l->aComprar->isPositive())
                                            {{ ListaCompras::rotuloEmbalagens($item) }}
                                            @if ($l->embalagens === null)<span class="olv-nota" style="font-weight: 400;">(sem embalagem de compra)</span>@endif
                                        @else
                                            <span style="font-weight: 400;">o estoque cobre</span>
                                        @endif
                                    </td>
                                    <td class="num">{{ $l->sobra?->isPositive() ? Formato::quantidade($l->sobra).' '.$unidade : '—' }}</td>
                                    @if ($dono)<td class="num">{{ $l->custo !== null ? Formato::moeda($l->custo) : 'sem custo' }}</td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    @if ($dono)
                        <tfoot>
                            <tr>
                                <th colspan="{{ $descontarEstoque ? 5 : 4 }}">Total estimado</th>
                                <th class="num">{{ Formato::moeda($lista['custo']) }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($dono && $lista['semCusto'] > 0)
                <p class="olv-nota" style="margin-top: 8px;">{{ $lista['semCusto'] }} insumo(s) sem custo (sem compra registrada): o total não inclui.</p>
            @endif
            @if ($lista['semEmbalagem'] > 0)
                <p class="olv-nota">{{ $lista['semEmbalagem'] }} insumo(s) sem embalagem de compra com conteúdo: a quantidade fica na unidade base. Cadastre a embalagem no insumo.</p>
            @endif
        @endif
    </x-filament::section>
</x-filament-panels::page>
