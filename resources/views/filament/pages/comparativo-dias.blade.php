@php
    use App\Domain\Indices\Calendario;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section>
        <div class="olv-filtros">
            <div>
                <label for="semanas">Período</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="semanas" wire:model.live="semanas">
                        <option value="4">Últimas 4 semanas</option>
                        <option value="8">Últimas 8 semanas</option>
                        <option value="12">Últimas 12 semanas</option>
                        <option value="26">Últimos 6 meses</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div class="olv-nota">{{ $fechamentos }} fechamento(s) no período.</div>
        </div>
    </x-filament::section>

    <x-filament::section heading="Custo de abrir a porta">
        <div class="olv-cards">
            <div class="olv-card"><span>Custo fixo por dia aberto (mês atual)</span><strong>{{ $custoFixoPorDia ? Formato::moeda($custoFixoPorDia) : '—' }}</strong></div>
            <div class="olv-card"><span>Margem de contribuição</span><strong>{{ Formato::percentual($mc) }}</strong></div>
            <div class="olv-card"><span>Faturamento mínimo para cobrir o dia</span><strong>{{ $custoFixoPorDia && $mc->isPositive() ? Formato::moeda($custoFixoPorDia->dividedBy($mc, 10, Brick\Math\RoundingMode::HalfUp)) : '—' }}</strong></div>
        </div>
        <p class="olv-nota" style="margin-top: 8px;">Custo fixo por dia = custos fixos do mês ÷ dias abertos. Fechar um dia não elimina o aluguel, mas mostra quais dias pagam a própria parte.</p>
    </x-filament::section>

    <x-filament::section heading="Por dia da semana">
        @if ($linhas === [])
            Nenhum fechamento lançado no período.
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr>
                            <th>Dia</th>
                            <th class="num">Dias</th>
                            <th class="num">Faturamento médio</th>
                            <th class="num">Atendimentos</th>
                            <th class="num">Ticket médio</th>
                            <th class="num">Atingimento</th>
                            <th class="num">Margem de contribuição</th>
                            <th class="num">Sobra após custo fixo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($linhas as $linha)
                            <tr>
                                <td>{{ Calendario::NOMES_DIAS[$linha->diaSemana] }}</td>
                                <td class="num">{{ $linha->dias }}</td>
                                <td class="num">{{ Formato::moeda($linha->faturamentoMedio) }}</td>
                                <td class="num">{{ $linha->atendimentosMedio ? Formato::numero($linha->atendimentosMedio, 1) : '—' }}</td>
                                <td class="num">{{ $linha->ticketMedio ? Formato::moeda($linha->ticketMedio) : '—' }}</td>
                                <td class="num {{ $linha->atingimento ? ($linha->atingimento->isGreaterThanOrEqualTo(1) ? 'olv-ok' : 'olv-acima') : '' }}">{{ $linha->atingimento ? Formato::percentual($linha->atingimento) : '—' }}</td>
                                <td class="num">{{ Formato::moeda($linha->margemContribuicao) }}</td>
                                <td class="num {{ $linha->resultado ? ($linha->resultado->isNegative() ? 'olv-acima' : 'olv-ok') : '' }}">{{ $linha->resultado ? Formato::moeda($linha->resultado) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
