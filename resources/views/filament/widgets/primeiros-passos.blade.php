<x-filament-widgets::widget>
    <x-filament::section heading="Primeiros passos" :description="$feitos.' de '.count($itens).' feitos. Esta lista some quando tudo estiver pronto.'">
        @foreach ($itens as $item)
            <div style="display: flex; gap: 10px; align-items: flex-start; padding: 6px 0; border-bottom: 1px solid rgba(127, 127, 127, .15);">
                <x-filament::icon
                    :icon="$item['feito'] ? 'heroicon-o-check-circle' : 'heroicon-o-ellipsis-horizontal-circle'"
                    style="width: 20px; height: 20px; flex-shrink: 0; margin-top: 1px; color: {{ $item['feito'] ? '#16a34a' : '#9ca3af' }};" />
                <div style="flex: 1; font-size: 14px; {{ $item['feito'] ? 'opacity: .6;' : '' }}">
                    <strong>{{ $item['titulo'] }}</strong>
                    <div style="font-size: 12px; opacity: .75;">{{ $item['dica'] }}</div>
                </div>
                @unless ($item['feito'])
                    @if ($item['chave'] === 'exemplo')
                        {{ $this->removerExemploAction }}
                    @else
                        <x-filament::link :href="$item['url']" size="sm">Fazer</x-filament::link>
                    @endif
                @endunless
            </div>
        @endforeach
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
