<x-filament-widgets::widget>
    <x-filament::section heading="Atenção">
        @forelse ($alertas as [$texto, $url])
            <a href="{{ $url }}" style="display: flex; gap: 8px; align-items: flex-start; padding: 6px 0; border-bottom: 1px solid rgba(127, 127, 127, .15);">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width: 18px; height: 18px; color: #d97706; flex-shrink: 0; margin-top: 2px;" />
                <span style="font-size: 14px;">{{ $texto }}</span>
            </a>
        @empty
            <div style="display: flex; gap: 8px; align-items: center; font-size: 14px;">
                <x-filament::icon icon="heroicon-o-check-circle" style="width: 18px; height: 18px; color: #16a34a;" />
                Tudo em ordem.
            </div>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
