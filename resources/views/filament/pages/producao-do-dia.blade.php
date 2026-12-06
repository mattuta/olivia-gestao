@php
    use App\Domain\Indices\Calendario;
    use App\Filament\Pages\Validades;
    use App\Filament\Resources\Produtos\ProdutoResource;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section description="Média vendida no mesmo dia da semana nas últimas 4 semanas + {{ Formato::percentual($margem) }} de margem − sobra reaproveitável do último fechamento.">
        <div class="olv-filtros">
            <div>
                <label for="dia">Dia</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="dia" type="date" wire:model.live="dia" />
                </x-filament::input.wrapper>
            </div>
            <div class="olv-nota">{{ Calendario::NOMES_DIAS[$diaSelecionado->dayOfWeek] }}, {{ $diaSelecionado->format('d/m/Y') }}</div>
        </div>
    </x-filament::section>

    <x-filament::section>
        @if ($sugestoes === [])
            Nenhum produto marcado como "Produzido antes de abrir". Marque na ficha do produto (ex.: pão de queijo, bolo).
            @if (auth()->user()->ehDono())<a href="{{ ProdutoResource::getUrl('index') }}" style="text-decoration: underline;">Ir para produtos</a>@endif
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th class="num">Produzir</th>
                            <th class="num">Média vendida</th>
                            <th class="num">Reaproveitável</th>
                            @foreach ($sugestoes[0]['historico'] as $ref)
                                <th class="num">{{ $ref['data']->format('d/m') }}</th>
                            @endforeach
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sugestoes as $linha)
                            @php($s = $linha['sugestao'])
                            <tr>
                                <td>{{ $linha['produto']->nome }}</td>
                                <td class="num" style="font-size: 18px; font-weight: 700;">{{ $s->quantidade ?? '—' }}</td>
                                <td class="num">{{ $s->media ? Formato::numero($s->media, 1).' ('.$s->dias.' dia'.($s->dias > 1 ? 's' : '').')' : 'sem histórico' }}</td>
                                <td class="num">{{ $s->reaproveitavel->isPositive() ? Formato::quantidade($s->reaproveitavel) : '—' }}</td>
                                @foreach ($linha['historico'] as $ref)
                                    <td class="num">{{ $ref['vendido'] !== null ? Formato::quantidade($ref['vendido']) : '—' }}</td>
                                @endforeach
                                {{-- registrar o lote feito (validade e etiqueta) --}}
                                <td style="text-align: right;">
                                    <x-filament::button tag="a" :href="Validades::urlRegistrar('produto:'.$linha['produto']->id)" color="gray" size="sm" icon="heroicon-o-tag">Registrar</x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="olv-nota">Vendido em cada dia = quantidade lançada no fechamento; sem ela, produzido − sobra. "—" = dia sem fechamento (não entra na média).</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
