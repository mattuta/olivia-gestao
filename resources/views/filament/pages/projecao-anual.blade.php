@php
    use App\Filament\Pages\PainelMes;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section>
        <div class="olv-filtros">
            <div>
                <label for="inicio">Começar em</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="inicio" type="month" wire:model.live="inicio" />
                </x-filament::input.wrapper>
            </div>
            <div class="olv-nota">Vazio = a partir do mês da abertura. Usa as contas fixas pela vigência de cada mês e os parâmetros atuais (CMV, taxas, perdas, lucro desejado).</div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <div class="olv-rolagem">
            <table class="olv-tabela">
                <thead>
                    <tr>
                        <th>Mês</th>
                        <th class="num">Custos fixos</th>
                        <th class="num">Eventuais</th>
                        <th class="num">Dias abertos</th>
                        <th class="num">Ponto de equilíbrio</th>
                        <th class="num">Meta do mês</th>
                        <th class="num">Meta do dia</th>
                        <th class="num">Clientes/dia</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($meses as $i => $linha)
                        @php
                            $r = $linha['indices']->resultado;
                            $anterior = $meses[$i - 1]['indices']->resultado->custosFixos ?? null;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ PainelMes::getUrl(['mes' => $linha['chave']]) }}" style="text-decoration: underline;">{{ $linha['nome'] }}</a>
                                @if ($linha['indices']->numeroMes)
                                    <span class="olv-nota">mês {{ $linha['indices']->numeroMes }}</span>
                                @endif
                            </td>
                            <td class="num {{ $anterior && ! $anterior->isEqualTo($r->custosFixos) ? 'olv-acima' : '' }}">{{ Formato::moeda($r->custosFixos) }}</td>
                            <td class="num">{{ $linha['indices']->custosFixos->eventuais->isPositive() ? Formato::moeda($linha['indices']->custosFixos->eventuais) : '—' }}</td>
                            <td class="num">{{ $linha['indices']->parametros->diasAbertos }}</td>
                            <td class="num">{{ $r->pontoEquilibrio ? Formato::moeda($r->pontoEquilibrio) : 'impossível' }}</td>
                            <td class="num">{{ $r->metaMes ? Formato::moeda($r->metaMes) : '—' }}</td>
                            <td class="num">{{ $r->metaDia ? Formato::moeda($r->metaDia) : '—' }}</td>
                            <td class="num">{{ $r->clientesDia ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="olv-nota">Em vermelho: mês em que os custos fixos mudam em relação ao anterior.</p>
    </x-filament::section>
</x-filament-panels::page>
