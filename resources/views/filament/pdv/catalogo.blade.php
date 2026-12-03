{{-- Grade de produtos e combos; precisa da fila de toques (filament.pdv.fila) num elemento acima --}}
@php
    use App\Support\Formato;
@endphp

<div>
    <div class="olv-pdv-filtros">
        <input type="search" class="olv-pdv-busca" placeholder="Buscar produto…" wire:model.live.debounce.300ms="busca" aria-label="Buscar produto">
        <button type="button" class="olv-pdv-chip" wire:click="$set('categoria', null)" aria-pressed="{{ $categoria === null ? 'true' : 'false' }}">Tudo</button>
        @foreach ($catalogo['categorias'] as $nomeCategoria)
            <button type="button" class="olv-pdv-chip" wire:click="$set('categoria', @js($nomeCategoria))" aria-pressed="{{ $categoria === $nomeCategoria ? 'true' : 'false' }}">{{ $nomeCategoria }}</button>
        @endforeach
    </div>

    @if ($catalogo['itens'] === [])
        <p class="olv-nota">Nenhum produto ativo com preço{{ $busca !== '' ? ' com esse nome' : '' }}.</p>
    @endif

    <div class="olv-pdv-grade">
        @foreach ($catalogo['itens'] as $item)
            <button type="button" wire:key="cat-{{ $item['tipo'] }}-{{ $item['id'] }}" @class(['olv-pdv-produto', 'combo' => $item['tipo'] === 'combo'])
                x-on:click="enfileirar(() => $wire.adicionar('{{ $item['tipo'] }}', {{ $item['id'] }}))">
                <strong>{{ $item['nome'] }}</strong>
                <span>{{ Formato::moeda($item['preco']) }}</span>
            </button>
        @endforeach
    </div>
</div>
