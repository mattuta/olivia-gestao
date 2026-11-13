@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <div class="olv-filtros">
        @foreach (['inicial' => 'Inventário inicial', 'final' => 'Inventário final'] as $campo => $rotulo)
            <div>
                <label for="{{ $campo }}">{{ $rotulo }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="{{ $campo }}" wire:model.live="{{ $campo }}">
                        <option value="">Selecione…</option>
                        @foreach ($inventarios as $id => $data)
                            <option value="{{ $id }}">{{ $data }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        @endforeach
        <x-filament::link :href="\App\Filament\Resources\Inventarios\InventarioResource::getUrl('create')" icon="heroicon-o-plus">
            Novo inventário
        </x-filament::link>
    </div>

    @if ($erro)
        <x-filament::section>
            <span class="olv-acima">{{ $erro }}</span>
        </x-filament::section>
    @elseif (! $resultado)
        <x-filament::section>
            O CMV real precisa de <strong>dois inventários fechados</strong>: um no início e outro no fim do período.
            O consumo entre eles = estoque inicial + compras − estoque final.
        </x-filament::section>
    @else
        <x-filament::section
            heading="CMV real"
            :description="'Compras e faturamento de '.$inventarioInicial->data->copy()->addDay()->format('d/m/Y').' a '.$inventarioFinal->data->format('d/m/Y').' ('.$fechamentos.' fechamento(s) do dia). Estoques valorizados pelo custo gravado ao fechar cada inventário.'">
            <div class="olv-cards">
                <div class="olv-card"><span>Estoque inicial</span><strong>{{ Formato::moeda($resultado->estoqueInicial) }}</strong></div>
                <div class="olv-card"><span>+ Compras</span><strong>{{ Formato::moeda($resultado->compras) }}</strong></div>
                <div class="olv-card"><span>− Estoque final</span><strong>{{ Formato::moeda($resultado->estoqueFinal) }}</strong></div>
                <div class="olv-card"><span>= CMV real</span><strong>{{ Formato::moeda($resultado->cmvValor) }}</strong></div>
                <div class="olv-card"><span>Faturamento</span><strong>{{ Formato::moeda($resultado->faturamento) }}</strong></div>
                <div class="olv-card"><span>CMV real %</span><strong>{{ $resultado->cmvPercentual ? Formato::percentual($resultado->cmvPercentual) : '—' }}</strong></div>
                <div class="olv-card"><span>CMV teórico % (fichas)</span><strong>{{ $resultado->cmvTeorico ? Formato::percentual($resultado->cmvTeorico) : '—' }}</strong></div>
                <div class="olv-card">
                    <span>Diferença (real − teórico)</span>
                    <strong @class(['olv-acima' => $resultado->diferenca?->isPositive(), 'olv-ok' => $resultado->diferenca && ! $resultado->diferenca->isPositive()])>
                        {{ $resultado->diferenca ? ($resultado->diferenca->isPositive() ? '+' : '').Formato::numero($resultado->diferenca->multipliedBy(100), 1).' p.p.' : '—' }}
                    </strong>
                </div>
            </div>

            @if ($resultado->faturamento->isZero())
                <p class="olv-nota olv-acima">Nenhum fechamento do dia no período: sem faturamento não há CMV real %.</p>
            @endif
            @if (! $teorico)
                <p class="olv-nota">CMV teórico indisponível: os fechamentos do período não têm vendas por produto lançadas.</p>
            @else
                <p class="olv-nota">
                    Teórico = mix vendido nos fechamentos × custo das fichas vigente hoje (faturamento do mix {{ Formato::moeda($teorico->faturamentoTotal) }}).
                    Real acima do teórico indica desperdício, porção maior que a ficha, consumo não lançado ou furo de estoque.
                </p>
            @endif
        </x-filament::section>

        @if ($resultado->naoContadosNoFinal() || $resultado->naoContadosNoInicial() || $resultado->consumosNegativos())
            <x-filament::section heading="Conferir">
                <ul style="list-style: disc; padding-left: 1.25rem;">
                    @if ($lista = $resultado->naoContadosNoFinal())
                        <li><strong>Não contados no inventário final</strong> (entram como estoque zero, todo o saldo vira consumo): {{ collect($lista)->map(fn ($l) => $l->dados->nome)->join(', ') }}.</li>
                    @endif
                    @if ($lista = $resultado->naoContadosNoInicial())
                        <li><strong>Não contados no inventário inicial</strong> (entram como estoque zero): {{ collect($lista)->map(fn ($l) => $l->dados->nome)->join(', ') }}.</li>
                    @endif
                    @if ($lista = $resultado->consumosNegativos())
                        <li class="olv-acima"><strong>Sobrou mais do que havia + entrou</strong> (erro de contagem ou compra não lançada): {{ collect($lista)->map(fn ($l) => $l->dados->nome)->join(', ') }}.</li>
                    @endif
                </ul>
            </x-filament::section>
        @endif

        <x-filament::section heading="Consumo por insumo" description="Maior consumo em R$ primeiro.">
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Insumo</th><th class="num">Inicial</th><th class="num">+ Compras</th><th class="num">− Final</th><th class="num">= Consumo</th><th class="num">Consumo R$</th><th class="num">% do CMV</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($resultado->linhas as $linha)
                            @php($d = $linha->dados)
                            <tr>
                                <td>{{ $d->nome }}</td>
                                <td class="num">{{ $d->contadoNoInicial ? Formato::quantidade($d->inicialQuantidade) : '—' }}</td>
                                <td class="num">{{ Formato::quantidade($d->comprasQuantidade) }}</td>
                                <td class="num">{{ $d->contadoNoFinal ? Formato::quantidade($d->finalQuantidade) : '—' }}</td>
                                <td @class(['num', 'olv-acima' => $linha->consumoNegativo()])>{{ Formato::quantidade($linha->consumoQuantidade) }} {{ $d->unidade }}</td>
                                <td class="num">{{ Formato::moeda($linha->consumoValor) }}</td>
                                <td class="num">{{ $linha->participacao ? Formato::percentual($linha->participacao) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="olv-nota">A comparação insumo a insumo com o consumo esperado pelas fichas depende da baixa pelas vendas (próxima etapa).</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
