@php
    use App\Domain\Indices\Calendario;
    use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
    use App\Support\Formato;

    $a = $acompanhamento;
    $r = $indices->resultado;
    $p = $indices->parametros;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section>
        <div class="olv-filtros">
            <div>
                <label for="mes">Mês</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="mes" type="month" wire:model.live="mes" />
                </x-filament::input.wrapper>
            </div>
            <div class="olv-nota">{{ $tituloMes }} · {{ $p->diasAbertos }} dias abertos · {{ $a->diasConsiderados }} já contam no acumulado</div>
        </div>
    </x-filament::section>

    <x-filament::section heading="Resumo">
        <div class="olv-cards">
            <div class="olv-card"><span>Realizado</span><strong>{{ Formato::moeda($a->realizado) }}</strong></div>
            <div class="olv-card"><span>Meta até hoje</span><strong>{{ Formato::moeda($a->metaAteHoje) }}</strong></div>
            <div class="olv-card"><span>Atingimento acumulado</span><strong class="{{ $a->atingimentoAcumulado?->isGreaterThanOrEqualTo(1) ? 'olv-ok' : 'olv-acima' }}">{{ $a->atingimentoAcumulado ? Formato::percentual($a->atingimentoAcumulado) : '—' }}</strong></div>
            <div class="olv-card"><span>Projeção de fechamento</span><strong>{{ $a->projecao ? Formato::moeda($a->projecao) : '—' }}</strong></div>
            <div class="olv-card"><span>Meta do mês · equilíbrio</span><strong>{{ $r->metaMes ? Formato::moeda($r->metaMes) : '—' }}</strong><span>{{ $r->pontoEquilibrio ? 'equilíbrio '.Formato::moeda($r->pontoEquilibrio) : 'equilíbrio impossível' }}</span></div>
            <div class="olv-card"><span>Ticket médio real</span><strong>{{ $a->ticketMedio ? Formato::moeda($a->ticketMedio) : '—' }}</strong></div>
            <div class="olv-card"><span>Faturamento por hora</span><strong>{{ $a->faturamentoPorHora ? Formato::moeda($a->faturamentoPorHora) : '—' }}</strong></div>
            <div class="olv-card"><span>Perda real (estimada {{ Formato::percentual($p->perdas) }})</span><strong>{{ $perda->percentual ? Formato::percentual($perda->percentual) : '—' }}</strong><span>descartado {{ Formato::moeda($perda->custoDescartado) }} · consumo {{ Formato::moeda($perda->custoConsumo) }}</span></div>
        </div>
        @if ($a->diasSemFechamento)
            <p class="olv-nota olv-acima" style="margin-top: 8px;">{{ count($a->diasSemFechamento) }} dia(s) aberto(s) sem fechamento contam como zero no acumulado e na projeção.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Dia a dia">
        <div class="olv-rolagem">
            <table class="olv-tabela">
                <thead>
                    <tr>
                        <th>Dia</th>
                        <th class="num">Meta</th>
                        <th class="num">Realizado</th>
                        <th class="num">Atingimento</th>
                        <th class="num">Meta acumulada</th>
                        <th class="num">Realizado acumulado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($a->linhas as $linha)
                        <tr @if (! $linha->passado) style="opacity: .55;" @endif>
                            <td>
                                <a href="{{ FechamentoDiarioResource::getUrl('create', ['data' => $linha->data->format('Y-m-d')]) }}" style="text-decoration: underline;">{{ $linha->data->format('d/m') }}</a>
                                <span class="olv-nota">{{ Calendario::NOMES_DIAS[(int) $linha->data->format('w')] }}{{ $linha->aberto ? '' : ' · extra' }}</span>
                            </td>
                            <td class="num">{{ $linha->meta ? Formato::moeda($linha->meta) : '—' }}</td>
                            <td class="num">
                                @if ($linha->realizado)
                                    {{ Formato::moeda($linha->realizado) }}
                                @elseif ($linha->passado)
                                    <span class="olv-acima">sem fechamento</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="num {{ $linha->atingimento ? ($linha->atingimento->isGreaterThanOrEqualTo(1) ? 'olv-ok' : 'olv-acima') : '' }}">{{ $linha->atingimento ? Formato::percentual($linha->atingimento) : '—' }}</td>
                            <td class="num">{{ $linha->passado ? Formato::moeda($linha->metaAcumulada) : '' }}</td>
                            <td class="num">{{ $linha->passado ? Formato::moeda($linha->realizadoAcumulado) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="olv-nota">Clique no dia para lançar ou editar o fechamento.</p>
    </x-filament::section>
</x-filament-panels::page>
