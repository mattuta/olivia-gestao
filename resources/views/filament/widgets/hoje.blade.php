@php
    use App\Domain\Indices\Calendario;
    use App\Support\Formato;

    $data = $hoje['data'];
    $atingiu = $hoje['meta'] && $hoje['realizado'] && $hoje['falta']->isZero();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Hoje · {{ Calendario::NOMES_DIAS[$data->dayOfWeek] }}, {{ $data->format('d/m') }}
        </x-slot>

        <x-slot name="afterHeader">
            <x-filament::button tag="a" :href="$urlFechamento" icon="heroicon-o-clipboard-document-check">
                {{ $hoje['fechamento'] ? 'Editar fechamento' : 'Lançar fechamento' }}
            </x-filament::button>
        </x-slot>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 16px;">
            @if (! $hoje['aberto'])
                <div>
                    <div style="font-size: 13px; opacity: .7;">Dia fechado no calendário</div>
                    <div style="font-size: 22px; font-weight: 700;">Sem meta hoje</div>
                </div>
                @if ($hoje['realizado'])
                    <div>
                        <div style="font-size: 13px; opacity: .7;">Vendido</div>
                        <div style="font-size: 22px; font-weight: 700;">{{ Formato::moeda($hoje['realizado']) }}</div>
                    </div>
                @endif
            @else
                <div>
                    <div style="font-size: 13px; opacity: .7;">Meta do dia</div>
                    <div style="font-size: 28px; font-weight: 700;">{{ $hoje['meta'] ? Formato::moeda($hoje['meta']) : '—' }}</div>
                </div>
                <div>
                    <div style="font-size: 13px; opacity: .7;">Vendido</div>
                    <div style="font-size: 28px; font-weight: 700;">{{ $hoje['realizado'] ? Formato::moeda($hoje['realizado']) : 'não lançado' }}</div>
                </div>
                <div>
                    <div style="font-size: 13px; opacity: .7;">{{ $atingiu ? 'Meta batida' : 'Falta' }}</div>
                    <div style="font-size: 28px; font-weight: 700; color: {{ $atingiu ? '#16a34a' : 'inherit' }};">
                        @if ($atingiu)
                            {{ Formato::moeda($hoje['realizado']->minus($hoje['meta'])) }} acima
                        @else
                            {{ $hoje['falta'] ? Formato::moeda($hoje['falta']) : '—' }}
                        @endif
                    </div>
                </div>
                @if ($hoje['clientes'])
                    <div>
                        <div style="font-size: 13px; opacity: .7;">≈ clientes ({{ $hoje['ticketReal'] ? 'ticket real' : 'ticket estimado' }} {{ Formato::moeda($hoje['ticket']) }})</div>
                        <div style="font-size: 28px; font-weight: 700;">{{ $hoje['clientes'] }}</div>
                    </div>
                @endif
            @endif
        </div>

        @if ($producao !== [])
            <div style="margin-top: 14px; font-size: 14px;">
                <a href="{{ $urlProducao }}" style="font-weight: 600; text-decoration: underline;">Produzir hoje:</a>
                {{ collect($producao)->map(fn ($linha) => $linha['sugestao']->quantidade.' × '.$linha['produto']->nome)->join(' · ') }}
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
