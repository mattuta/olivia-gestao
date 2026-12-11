@php
    use App\Domain\Equipe\TipoLancamento;
    use App\Support\Formato;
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
            <div class="olv-nota">Diária × dias trabalhados, hora × horas trabalhadas (pela escala conferida) e mensal proporcional aos dias de vínculo no mês, mais extras, menos descontos.</div>
        </div>
    </x-filament::section>

    <x-filament::section :heading="$this->rotuloMes()">
        @if ($linhas->isEmpty())
            Ninguém na equipe neste mês. Cadastre em <a href="{{ \App\Filament\Resources\Colaboradores\ColaboradorResource::getUrl('index') }}" style="text-decoration: underline;">Colaboradores</a>.
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr>
                            <th>Pessoa</th>
                            <th>Trabalho</th>
                            <th>Remuneração</th>
                            <th class="num">Extras</th>
                            <th class="num">Descontos</th>
                            <th class="num">Total</th>
                            @if ($nasMetas)<th class="num" title="Custo previsto com encargos que entra nos custos fixos das metas">Previsto nas metas</th>@endif
                            <th>Situação</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($linhas as $linha)
                            @php($c = $linha['colaborador'])
                            @php($r = $linha['calculo'])
                            @php($p = $linha['pagamento'])
                            <tr>
                                <td><strong>{{ $c->nomeCurto() }}</strong>@if ($c->funcao)<div class="olv-nota">{{ $c->funcao }}</div>@endif</td>
                                <td>
                                    {{ $r->diasTrabalhados }} dia(s) · {{ Formato::quantidade($r->horasTrabalhadas) }} h
                                    @if ($r->faltas > 0)<div class="olv-nota">{{ $r->faltas }} falta(s)</div>@endif
                                </td>
                                <td>
                                    @forelse ($p ? $p->detalhes['linhas'] : array_map(fn ($l) => ['descricao' => $l->descricao, 'unitario' => (string) $l->unitario, 'valor' => (string) $l->valor], $r->linhas) as $l)
                                        <div>{{ Formato::moeda($l['valor']) }} <span class="olv-nota">{{ $l['descricao'] }} × {{ Formato::moeda($l['unitario']) }}</span></div>
                                    @empty
                                        <span class="olv-nota">—</span>
                                    @endforelse
                                </td>
                                <td class="num">{{ Formato::moeda($p->extras ?? $r->extras) }}</td>
                                <td class="num">{{ Formato::moeda($p->descontos ?? $r->descontos) }}</td>
                                <td class="num"><strong>{{ Formato::moeda($p->total ?? $r->total) }}</strong></td>
                                @if ($nasMetas)<td class="num">{{ Formato::moeda($linha['previsto']) }}</td>@endif
                                <td>
                                    @if ($p)
                                        <span class="olv-ok">Pago em {{ $p->data_pagamento->format('d/m') }}</span>@if ($p->meio)<span class="olv-nota"> · {{ $p->meio }}</span>@endif
                                        @if (! \Brick\Math\BigDecimal::of($p->total)->isEqualTo($r->total))
                                            <div class="olv-nota">o cálculo de hoje daria {{ Formato::moeda($r->total) }}</div>
                                        @endif
                                    @else
                                        Aberto
                                        @foreach ($r->avisos as $aviso)
                                            <div class="olv-acima" style="font-size: 12px;">{{ $aviso }}</div>
                                        @endforeach
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    @if ($p)
                                        <x-filament::button tag="a" :href="route('equipe.recibo', ['pagamento' => $p, 'auto' => 1])" target="_blank" color="gray" size="sm" icon="heroicon-o-printer">Recibo</x-filament::button>
                                        {{ ($this->reabrirAction)(['pagamento' => $p->id]) }}
                                    @else
                                        {{ ($this->lancarAction)(['colaborador' => $c->id]) }}
                                        {{ ($this->fecharAction)(['colaborador' => $c->id]) }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5">Total do mês</th>
                            <th class="num">{{ Formato::moeda($total) }}</th>
                            @if ($nasMetas)<th class="num">{{ Formato::moeda($linhas->reduce(fn ($s, $l) => $s->plus($l['previsto']), \Brick\Math\BigDecimal::zero())) }}</th>@endif
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Extras e descontos do mês">
        @if ($lancamentos->isEmpty())
            <span class="olv-nota">Nenhum lançamento. Use <strong>Lançar</strong> na linha da pessoa (adiantamento, vale, bônus, transporte).</span>
        @else
            <table class="olv-tabela">
                <thead>
                    <tr><th>Data</th><th>Pessoa</th><th>Descrição</th><th class="num">Valor</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($lancamentos as $l)
                        <tr>
                            <td>{{ $l->data->format('d/m') }}</td>
                            <td>{{ $l->colaborador->nomeCurto() }}</td>
                            <td>{{ $l->descricao }}</td>
                            <td class="num">{{ $l->tipo === TipoLancamento::Desconto ? '− ' : '+ ' }}{{ Formato::moeda($l->valor) }}</td>
                            <td style="text-align: right;">
                                @unless (in_array($l->colaborador_id, $pagos, true))
                                    {{ ($this->excluirLancamentoAction)(['lancamento' => $l->id]) }}
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
