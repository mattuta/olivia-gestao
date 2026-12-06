<x-filament-widgets::widget>
    <x-filament::section heading="Validade" :description="count($avisos) === 1 ? '1 item vencido ou perto de vencer.' : count($avisos).' itens vencidos ou perto de vencer.'">
        <x-slot name="afterHeader">
            <x-filament::button tag="a" :href="$url" color="gray" size="sm">Ver validades</x-filament::button>
        </x-slot>
        @foreach ($avisos as $aviso)
            <div style="display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; padding: 6px 0; border-bottom: 1px solid rgba(127, 127, 127, .15);">
                <x-filament::badge :color="$aviso->situacao->cor()">{{ $aviso->situacao->rotulo($aviso->dias) }}</x-filament::badge>
                <strong>{{ $aviso->nome }}</strong>
                <span style="font-size: 13px; opacity: .75;">{{ $aviso->detalhe }} · validade {{ \Carbon\CarbonImmutable::parse($aviso->validade)->format('d/m/Y') }}</span>
            </div>
        @endforeach
    </x-filament::section>
</x-filament-widgets::widget>
