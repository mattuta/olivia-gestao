{{-- Linhas do pedido montado na tela (ainda não gravado) --}}
@php
    use App\Support\Formato;
@endphp

@foreach ($carrinho as $indice => $item)
    @php($linha = $resultado?->linhas[$indice] ?? null)
    <div class="olv-pdv-linha" wire:key="linha-{{ $indice }}">
        <div class="olv-pdv-linha-topo">
            <div class="olv-pdv-linha-nome" wire:click="abrirLinha({{ $indice }})" title="Observação e desconto">
                {{ $item['tipo'] === 'avulso' ? $item['descricao'] : ($catalogo['nomes'][$item['tipo'].':'.$item['id']] ?? 'Item indisponível') }}
                @if ($item['tipo'] === 'avulso')<small>Avulso</small>@endif
                @if ($item['observacao'] !== '')<small>{{ $item['observacao'] }}</small>@endif
                @if ($linha && $linha->liquido->isZero())<small>Cortesia</small>
                @elseif ($linha && $linha->liquido->isLessThan($linha->bruto))<small>Desconto {{ Formato::moeda($linha->bruto->minus($linha->liquido)) }}</small>@endif
            </div>
            <div class="olv-pdv-qtd">
                <button type="button" x-on:click="enfileirar(() => $wire.alterarQuantidade({{ $indice }}, -1))" aria-label="Menos">−</button>
                <span>{{ Formato::quantidade($item['quantidade']) }}</span>
                <button type="button" x-on:click="enfileirar(() => $wire.alterarQuantidade({{ $indice }}, 1))" aria-label="Mais">+</button>
            </div>
            <div class="olv-pdv-valor">{{ $linha ? Formato::moeda($linha->liquido) : '—' }}</div>
        </div>

        @if ($linhaAberta === $indice)
            <div class="olv-pdv-detalhe">
                <div style="grid-column: 1 / -1;">
                    <label for="obs-{{ $indice }}">Observação</label>
                    <input id="obs-{{ $indice }}" type="text" maxlength="255" placeholder="ex.: sem açúcar" wire:model.blur="carrinho.{{ $indice }}.observacao">
                </div>
                <div>
                    <label for="desc-{{ $indice }}">Desconto (R$)</label>
                    <input id="desc-{{ $indice }}" type="number" inputmode="decimal" step="0.01" min="0" wire:model.blur="carrinho.{{ $indice }}.desconto">
                </div>
                <div style="display: flex; gap: 6px; align-items: end;">
                    <button type="button" class="olv-pdv-mini" wire:click="cortesia({{ $indice }})">{{ $linha && $linha->liquido->isZero() ? 'Tirar cortesia' : 'Cortesia' }}</button>
                    <button type="button" class="olv-pdv-mini" wire:click="remover({{ $indice }})">Remover</button>
                </div>
            </div>
        @endif
    </div>
@endforeach
