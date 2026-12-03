@php
    use App\Domain\Vendas\SituacaoMesa;
    use App\Filament\Pdv\Pages\CaixaPdv;
    use App\Filament\Pdv\Pages\ContaMesaPdv;
    use App\Services\MesaService;
    use App\Support\Formato;

    $temMapa = $mapa['areas'] !== [];
    $avulsas = $mapa['avulsas'];
@endphp

<x-filament-panels::page>
    @include('filament.pdv.estilos')
    <style>
        .olv-mesas { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
        .olv-mesa { position: relative; display: flex; flex-direction: column; gap: 6px; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); box-shadow: var(--olv-sombra); padding: 12px 14px; color: var(--olv-tinta); min-height: 132px; }
        a.olv-mesa:active { transform: translate(2px, 2px); box-shadow: var(--olv-sombra-p); }
        .olv-mesa-topo { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; }
        .olv-mesa-numero { font-size: 28px; font-weight: 800; line-height: 1.05; }
        .olv-mesa-numero.longo { font-size: 21px; }
        .olv-mesa-numero small { display: block; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; opacity: .7; margin-bottom: 4px; }
        .olv-mesa-selo { font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; border: 2px solid var(--olv-tinta); border-radius: 999px; padding: 2px 8px; background: var(--olv-branco); white-space: nowrap; }
        .olv-mesa-total { font-size: 18px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .olv-mesa-info { font-size: 13px; color: var(--olv-tinta); display: flex; justify-content: space-between; gap: 6px; }
        .olv-mesa-botoes { margin-top: auto; display: flex; gap: 6px; flex-wrap: wrap; }
        .olv-mesa-botoes button { flex: 1 1 auto; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); font-weight: 700; font-size: 14px; padding: 6px 8px; box-shadow: var(--olv-sombra-p); }
        .olv-mesa-botoes button:active { transform: translate(2px, 2px); box-shadow: none; }
        .olv-mesa-botoes button.principal { background: var(--olv-tinta); color: var(--olv-branco); }
        /* verde livre, vermelho ocupada, amarelo reservada: fundo claro + faixa forte à esquerda + a palavra no selo */
        .olv-mesa.livre { background: #dcf3e1; border-left: 10px solid #1e8a3e; }
        .olv-mesa.ocupada { background: #fbdcd8; border-left: 10px solid #c2362b; }
        .olv-mesa.reservada { background: #fdf0b8; border-left: 10px solid #d9a400; }
        .olv-mesa.livre .olv-mesa-selo { background: #1e8a3e; border-color: #1e8a3e; color: #fff; }
        .olv-mesa.ocupada .olv-mesa-selo { background: #c2362b; border-color: #c2362b; color: #fff; }
        .olv-mesa.reservada .olv-mesa-selo { background: var(--olv-amarelo); }
        .olv-mesa.avulsa { background: var(--olv-branco); }
        .olv-mesa-atraso { color: #b91c1c; font-weight: 700; }
        .olv-area { margin: 4px 0 10px; font-size: 13px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--olv-marinho); }
        .olv-legenda { display: flex; flex-wrap: wrap; gap: 8px 16px; font-size: 14px; font-weight: 600; }
        .olv-legenda span { display: inline-flex; align-items: center; gap: 6px; }
        .olv-legenda i { width: 14px; height: 14px; border-radius: 3px; border: 2px solid var(--olv-tinta); display: inline-block; }
    </style>

    @if ($caixa === null)
        <x-filament::section>
            O caixa está fechado. Abra o caixa para abrir contas de mesa{{ $temMapa ? ' (dá para reservar mesmo assim)' : '' }}.
            <x-filament::button tag="a" :href="CaixaPdv::getUrl(panel: 'pdv')" style="margin-left: 8px;">Ir para o caixa</x-filament::button>
        </x-filament::section>
    @elseif (! $temMapa && $avulsas === [])
        <x-filament::section>
            Nenhuma mesa aberta. Use <strong>Abrir mesa</strong> e digite o número da mesa.
            @if (auth()->user()->ehDono())
                Para ter o mapa do salão (livre, ocupada, reservada), cadastre as mesas em <strong>Gestão → Sistema → Mesas do salão</strong>.
            @endif
        </x-filament::section>
    @endif

    <div wire:poll.30s style="display: flex; flex-direction: column; gap: 22px;">
        @if ($temMapa)
            <div class="olv-legenda" aria-label="Legenda">
                <span><i style="background: #1e8a3e;"></i> Livre: {{ $mapa['contagem']['livre'] }}</span>
                <span><i style="background: #c2362b;"></i> Ocupada: {{ $mapa['contagem']['ocupada'] }}</span>
                <span><i style="background: var(--olv-amarelo);"></i> Reservada: {{ $mapa['contagem']['reservada'] }}</span>
            </div>

            @foreach ($mapa['areas'] as $area)
                <section wire:key="area-{{ $loop->index }}">
                    @if ($area['nome'] !== null || count($mapa['areas']) > 1)
                        <h2 class="olv-area">{{ $area['nome'] ?? 'Sem área' }}</h2>
                    @endif
                    <div class="olv-mesas">
                        @foreach ($area['mesas'] as ['mesa' => $mesa, 'situacao' => $situacao, 'conta' => $conta, 'atraso' => $atraso])
                            @if ($situacao === SituacaoMesa::Ocupada)
                                @php($resumo = MesaService::resumo($conta))
                                <a href="{{ ContaMesaPdv::urlDa($conta) }}" wire:key="mesa-{{ $mesa->id }}" class="olv-mesa ocupada">
                                    <div class="olv-mesa-topo">
                                        <span class="olv-mesa-selo">Ocupada</span>
                                        <div @class(['olv-mesa-numero', 'longo' => mb_strlen($mesa->numero) > 4])><small>Mesa</small>{{ $mesa->numero }}</div>
                                    </div>
                                    <div class="olv-mesa-total">{{ Formato::moeda($resumo['total']) }}</div>
                                    <div class="olv-mesa-info">
                                        <span>{{ $resumo['itens'] }} {{ $resumo['itens'] === '1' ? 'item' : 'itens' }}</span>
                                        <span>{{ MesaService::tempoAberta($conta) }}</span>
                                    </div>
                                    @if ($resumo['pago']->isPositive())
                                        <div class="olv-mesa-info"><span>Falta</span><strong>{{ Formato::moeda($resumo['restante']) }}</strong></div>
                                    @endif
                                </a>
                            @else
                                <div wire:key="mesa-{{ $mesa->id }}" @class(['olv-mesa', $situacao->value])>
                                    <div class="olv-mesa-topo">
                                        <span class="olv-mesa-selo">{{ $situacao->rotulo() }}</span>
                                        <div @class(['olv-mesa-numero', 'longo' => mb_strlen($mesa->numero) > 4])><small>Mesa</small>{{ $mesa->numero }}</div>
                                    </div>
                                    @if ($situacao === SituacaoMesa::Reservada)
                                        <div class="olv-mesa-info"><strong>{{ $mesa->reserva_nome }}</strong><strong>{{ $mesa->reserva_em->format('H:i') }}</strong></div>
                                        @if ($atraso > 0)
                                            <div class="olv-mesa-info olv-mesa-atraso">atrasada {{ $atraso < 60 ? $atraso.' min' : intdiv($atraso, 60).' h '.str_pad($atraso % 60, 2, '0', STR_PAD_LEFT) }}</div>
                                        @endif
                                        @if ($mesa->reserva_obs)
                                            <div class="olv-mesa-info">{{ $mesa->reserva_obs }}</div>
                                        @endif
                                    @elseif ($mesa->lugares)
                                        <div class="olv-mesa-info">{{ $mesa->lugares }} {{ $mesa->lugares === 1 ? 'lugar' : 'lugares' }}</div>
                                    @endif
                                    <div class="olv-mesa-botoes">
                                        @if ($caixa)
                                            <button type="button" class="principal" wire:click="mountAction('abrirConta', { mesa: {{ $mesa->id }} })">Abrir conta</button>
                                        @endif
                                        @if ($situacao === SituacaoMesa::Reservada)
                                            <button type="button" wire:click="mountAction('reservar', { mesa: {{ $mesa->id }} })">Editar</button>
                                            <button type="button" wire:click="mountAction('cancelarReserva', { mesa: {{ $mesa->id }} })">Cancelar reserva</button>
                                        @else
                                            <button type="button" wire:click="mountAction('reservar', { mesa: {{ $mesa->id }} })">Reservar</button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif

        @if ($avulsas !== [])
            <section>
                @if ($temMapa)
                    <h2 class="olv-area">Fora do mapa</h2>
                @endif
                <div class="olv-mesas">
                    @foreach ($avulsas as $conta)
                        @php($resumo = MesaService::resumo($conta))
                        <a href="{{ ContaMesaPdv::urlDa($conta) }}" wire:key="conta-{{ $conta->id }}" @class(['olv-mesa', 'ocupada' => $temMapa, 'avulsa' => ! $temMapa])>
                            <div class="olv-mesa-topo">
                                @if ($temMapa)
                                    <span class="olv-mesa-selo">Ocupada</span>
                                @endif
                                <div @class(['olv-mesa-numero', 'longo' => mb_strlen($conta->mesa) > 4])><small>Mesa</small>{{ $conta->mesa }}</div>
                            </div>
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
                @unless ($temMapa)
                    <p class="olv-nota" style="margin-top: 10px;">{{ count($avulsas) }} {{ count($avulsas) === 1 ? 'mesa aberta' : 'mesas abertas' }}.</p>
                @endunless
            </section>
        @endif
    </div>
</x-filament-panels::page>
