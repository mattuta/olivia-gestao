@php
    use App\Support\Formato;
@endphp

<x-filament-widgets::widget>
    <x-filament::section heading="Validade" :description="count($avisos) === 1 ? '1 compra vencida ou perto de vencer.' : count($avisos).' compras vencidas ou perto de vencer.'">
        <x-slot name="afterHeader">
            <x-filament::button tag="a" :href="$url" color="gray" size="sm">Ver validades</x-filament::button>
        </x-slot>
        @foreach ($avisos as ['lote' => $lote, 'item' => $item])
            <div style="display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; padding: 6px 0; border-bottom: 1px solid rgba(127, 127, 127, .15);">
                <x-filament::badge :color="$lote->situacao->cor()">{{ $lote->situacao->rotulo($lote->dias) }}</x-filament::badge>
                <strong>{{ $item->insumo->nome }}</strong>
                <span style="font-size: 13px; opacity: .75;">{{ Formato::quantidade($lote->restante) }} {{ $item->insumo->unidade_base->value }} · validade {{ $item->validade->format('d/m/Y') }}</span>
            </div>
        @endforeach
    </x-filament::section>
</x-filament-widgets::widget>
