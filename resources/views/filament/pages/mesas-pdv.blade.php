@php
    use App\Filament\Pdv\Pages\CaixaPdv;
    use App\Filament\Pdv\Pages\ContaMesaPdv;
    use App\Services\MesaService;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.pdv.estilos')
    <style>
        .olv-mesas { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; }
        .olv-mesa { display: flex; flex-direction: column; gap: 6px; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); box-shadow: var(--olv-sombra); padding: 12px 14px; color: var(--olv-tinta); }
        .olv-mesa:active { transform: translate(2px, 2px); box-shadow: var(--olv-sombra-p); }
        .olv-mesa-numero { font-size: 28px; font-weight: 800; line-height: 1; }
        .olv-mesa-numero small { display: block; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; opacity: .7; margin-bottom: 4px; }
        .olv-mesa-total { font-size: 18px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .olv-mesa-info { font-size: 13px; color: var(--olv-marinho); display: flex; justify-content: space-between; gap: 6px; }
        .olv-mesa.parcial { background: var(--olv-creme); }
    </style>

    @if ($caixa === null)
        <x-filament::section>
            O caixa está fechado. Abra o caixa para abrir mesas.
            <x-filament::button tag="a" :href="CaixaPdv::getUrl(panel: 'pdv')" style="margin-left: 8px;">Ir para o caixa</x-filament::button>
        </x-filament::section>
    @elseif ($contas->isEmpty())
        <x-filament::section>
            Nenhuma mesa aberta. Use <strong>Abrir mesa</strong> e digite o número da mesa.
        </x-filament::section>
    @endif

    @if ($contas->isNotEmpty())
        <div class="olv-mesas" wire:poll.30s>
            @foreach ($contas as $conta)
                @php($resumo = MesaService::resumo($conta))
                <a href="{{ ContaMesaPdv::urlDa($conta) }}" wire:key="mesa-{{ $conta->id }}" @class(['olv-mesa', 'parcial' => $resumo['pago']->isPositive()])>
                    <div class="olv-mesa-numero"><small>Mesa</small>{{ $conta->mesa }}</div>
                    <div class="olv-mesa-total">{{ Formato::moeda($resumo['total']) }}</div>
                    <div class="olv-mesa-info">
                        <span>{{ $resumo['itens'] }} {{ $resumo['itens'] === '1' ? 'item' : 'itens' }}</span>
                        <span>{{ MesaService::tempoAberta($conta) }}</span>
                    </div>
                    @if ($resumo['pago']->isPositive())
                        <div class="olv-mesa-info"><span>Falta</span><strong>{{ Formato::moeda($resumo['restante']) }}</strong></div>
                    @endif
                </a>
            @endforeach
        </div>
        <p class="olv-nota" style="margin-top: 10px;">{{ $contas->count() }} {{ $contas->count() === 1 ? 'mesa aberta' : 'mesas abertas' }} · em creme, conta com parte já paga.</p>
    @endif
</x-filament-panels::page>
