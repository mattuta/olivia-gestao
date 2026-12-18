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
        <button type="button" class="olv-pdv-chip" wire:click="$toggle('avulsoAberto')" aria-pressed="{{ $avulsoAberto ? 'true' : 'false' }}">+ Item avulso</button>
    </div>

    @if ($avulsoAberto)
        {{-- algo sem ficha (ex.: água da geladeira, encomenda): só descrição e preço, sem custo nem baixa de estoque --}}
        <form class="olv-pdv-pagamento olv-pdv-avulso" wire:submit="adicionarAvulso">
            <div>
                <label for="avulso-descricao">Descrição</label>
                <input id="avulso-descricao" type="text" maxlength="60" placeholder="ex.: Água sem gás" wire:model="avulsoDescricao" autofocus>
            </div>
            <div>
                <label for="avulso-preco">Preço (R$)</label>
                <input id="avulso-preco" type="text" inputmode="decimal" placeholder="0,00" wire:model="avulsoPreco">
            </div>
            <button type="submit" class="olv-pdv-mini">Adicionar</button>
        </form>
    @endif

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
