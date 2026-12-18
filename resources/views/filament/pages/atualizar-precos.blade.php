@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')
    <style>
        .olv-precos input.fi-input, .olv-precos select.fi-select-input { width: 100%; min-width: 0; }
        .olv-precos .col-preco { width: 110px; }
        .olv-precos .col-qtd { width: 80px; }
        .olv-precos .col-emb { min-width: 170px; }
        .olv-precos .erro { color: #dc2626; font-size: 12px; }
        .olv-precos .projetado { font-size: 12px; }
    </style>

    <x-filament::section>
        <div class="olv-filtros">
            <div>
                <label for="data">Data da compra</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="data" type="date" wire:model="data" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="fornecedor">Fornecedor (opcional)</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="fornecedor" wire:model="fornecedorId">
                        <option value="">—</option>
                        @foreach ($fornecedores as $id => $nome)
                            <option value="{{ $id }}">{{ $nome }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="busca">Buscar insumo</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="busca" type="search" wire:model.live.debounce.400ms="busca" placeholder="Nome" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="categoria">Categoria</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="categoria" wire:model.live="categoriaId">
                        <option value="">Todas</option>
                        @foreach ($categorias as $id => $nome)
                            <option value="{{ $id }}">{{ $nome }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <label style="display: flex; gap: 6px; align-items: center; margin: 0 0 8px;">
                <x-filament::input.checkbox wire:model.live="soSemCompra" />
                Só os ainda não comprados
            </label>
        </div>
        <p class="olv-nota" style="margin-top: 8px;">
            Digite o preço de <b>uma embalagem</b> e quantas comprou (vazio = 1). As linhas preenchidas viram uma compra só, e o custo das fichas é refeito.
            Insumo ainda não comprado: o preço vira um <b>custo projetado</b>, que vale até a primeira compra (marque "Comprei" para lançar como compra).
            Apagar o preço projetado tira a projeção.
        </p>
    </x-filament::section>

    <x-filament::section>
        @if ($grupos->isEmpty())
            Nenhum insumo encontrado.
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela olv-precos">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th>Último preço</th>
                            <th class="col-emb">Embalagem</th>
                            <th class="col-preco">Preço da embalagem</th>
                            <th class="col-qtd">Qtd.</th>
                        </tr>
                    </thead>
                    @foreach ($grupos as $categoria => $insumos)
                        <tbody>
                            <tr><th colspan="5" style="padding-top: 14px;">{{ $categoria }}</th></tr>
                            @foreach ($insumos as $insumo)
                                @php($semCompra = ! $insumo->compra_itens_exists)
                                @php($projetando = $semCompra && ! ($linhas[$insumo->id]['comprei'] ?? false))
                                <tr wire:key="preco-{{ $insumo->id }}">
                                    <td>
                                        {{ $insumo->nome }}
                                        @if ($semCompra)
                                            <div class="projetado">
                                                <label style="display: inline-flex; gap: 4px; align-items: center;">
                                                    <x-filament::input.checkbox wire:model.live="linhas.{{ $insumo->id }}.comprei" />
                                                    Comprei
                                                </label>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! $semCompra)
                                            {{ $ultimos[$insumo->id] ?? '—' }}
                                        @elseif ($insumo->custo_projetado !== null)
                                            <span class="olv-nota">projetado: {{ Formato::moeda($insumo->preco_projetado) }}</span>
                                        @else
                                            <span class="olv-nota">ainda não comprado</span>
                                        @endif
                                    </td>
                                    <td class="col-emb">
                                        @if ($insumo->embalagens->isEmpty())
                                            <span class="olv-nota">sem embalagem: cadastre no insumo</span>
                                        @else
                                            <select class="fi-select-input" wire:model="linhas.{{ $insumo->id }}.embalagem_id" aria-label="Embalagem de {{ $insumo->nome }}">
                                                @foreach ($insumo->embalagens as $embalagem)
                                                    <option value="{{ $embalagem->id }}" @disabled($embalagem->pendente())>{{ $embalagem->rotulo() }}{{ $embalagem->pendente() ? ' (sem conteúdo)' : '' }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </td>
                                    <td class="col-preco">
                                        <input type="text" inputmode="decimal" class="fi-input" wire:model="linhas.{{ $insumo->id }}.preco"
                                            placeholder="{{ $projetando ? 'projetado' : 'R$' }}" aria-label="Preço de {{ $insumo->nome }}" @disabled($insumo->embalagens->isEmpty())>
                                        @error("linhas.{$insumo->id}.preco")<div class="erro">{{ $message }}</div>@enderror
                                    </td>
                                    <td class="col-qtd">
                                        @unless ($projetando)
                                            <input type="text" inputmode="decimal" class="fi-input" wire:model="linhas.{{ $insumo->id }}.qtd" placeholder="1" aria-label="Quantidade de {{ $insumo->nome }}">
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        @endif

        <div style="display: flex; gap: 8px; margin-top: 12px;">
            <x-filament::button wire:click="registrar" icon="heroicon-o-check">Registrar</x-filament::button>
            <x-filament::button color="gray" wire:click="limparFiltros">Limpar filtros</x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
