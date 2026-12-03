@php
    use App\Support\Formato;

    $pontos = fn ($fracao) => $fracao === null ? '—' : ($fracao->isNegative() ? '−' : '+').Formato::numero($fracao->abs()->multipliedBy(100), 1).' p.p.';
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')
    <style>
        /* Barras: uma série (azul da marca), cantos de 4px só no topo, presas à base, 2px entre barras */
        .olv-horas { display: flex; align-items: flex-end; gap: 2px; height: 180px; padding-top: 22px; border-bottom: 1px solid rgba(21, 42, 82, .35); }
        .olv-hora { position: relative; flex: 1 1 0; min-width: 18px; height: 100%; display: flex; align-items: flex-end; outline: none; }
        .olv-hora-barra { width: 100%; background: #3c60a9; border-radius: 4px 4px 0 0; min-height: 2px; }
        .olv-hora:hover .olv-hora-barra, .olv-hora:focus-visible .olv-hora-barra { background: #294984; }
        .olv-hora-rotulo { position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%); font-size: 11px; font-weight: 700; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .olv-hora-leitura { margin: 0 0 6px; min-height: 20px; font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; }
        .olv-horas-eixo { display: flex; gap: 2px; font-size: 11px; opacity: .75; margin-top: 4px; }
        .olv-horas-eixo span { flex: 1 1 0; min-width: 18px; text-align: center; }
        .olv-tabela-produtos td:first-child { min-width: 170px; }
    </style>

    <x-filament::section>
        <div class="olv-filtros">
            <div>
                <label for="inicio">De</label>
                <x-filament::input.wrapper><x-filament::input id="inicio" type="date" wire:model.live="inicio" /></x-filament::input.wrapper>
            </div>
            <div>
                <label for="fim">Até</label>
                <x-filament::input.wrapper><x-filament::input id="fim" type="date" wire:model.live="fim" /></x-filament::input.wrapper>
            </div>
            <div class="olv-nota">Vendas pagas no PDV de {{ $periodoInicio->format('d/m/Y') }} a {{ $periodoFim->format('d/m/Y') }}, pelo dia do pagamento. Canceladas ficam de fora.</div>
        </div>
    </x-filament::section>

    @if ($cmv->linhas === [])
        <x-filament::section>Nenhuma venda paga no PDV neste período.</x-filament::section>
    @else
        <x-filament::section heading="CMV praticado × a preço de tabela"
            description="O mesmo custo (copiado na hora da venda) sobre o que foi cobrado e sobre o preço de tabela. A diferença é o peso dos descontos e das cortesias. O CMV teórico do cardápio (fichas) não muda.">
            <div class="olv-cards">
                <div class="olv-card"><span>A preço de tabela</span><strong>{{ Formato::moeda($cmv->total->bruto) }}</strong></div>
                <div class="olv-card"><span>Descontos</span><strong>{{ Formato::moeda($cmv->total->descontos) }}</strong></div>
                <div class="olv-card"><span>Cortesias</span><strong>{{ Formato::moeda($cmv->total->cortesias) }}</strong></div>
                <div class="olv-card"><span>Faturamento (cobrado)</span><strong>{{ Formato::moeda($cmv->total->faturamento) }}</strong></div>
                <div class="olv-card"><span>Custo das vendas</span><strong>{{ Formato::moeda($cmv->total->custo) }}</strong></div>
                <div class="olv-card"><span>CMV a preço de tabela</span><strong>{{ $cmv->total->cmvTabela ? Formato::percentual($cmv->total->cmvTabela) : '—' }}</strong></div>
                <div class="olv-card"><span>CMV praticado</span><strong>{{ $cmv->total->cmvPraticado ? Formato::percentual($cmv->total->cmvPraticado) : '—' }}</strong></div>
                <div class="olv-card"><span>Descontos e cortesias no CMV</span><strong>{{ $pontos($cmv->total->diferenca()) }}</strong></div>
            </div>

            @if ($cmv->semCusto !== [])
                <p class="olv-nota olv-acima" style="margin-top: 10px;">Custo incompleto na hora da venda (entrou como R$ 0): {{ implode(', ', $cmv->semCusto) }}.</p>
            @endif

            <div class="olv-rolagem" style="margin-top: 14px;">
                <table class="olv-tabela olv-tabela-produtos">
                    <thead>
                        <tr>
                            <th>Produto / combo</th><th class="num">Qtd.</th><th class="num">A preço de tabela</th><th class="num">Descontos</th><th class="num">Cortesias</th>
                            <th class="num">Cobrado</th><th class="num">Custo</th><th class="num">CMV tabela</th><th class="num">CMV praticado</th><th class="num">Diferença</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([...$cmv->linhas, $cmv->total] as $linha)
                            <tr @style(['font-weight: 700' => $loop->last])>
                                <td>{{ $linha->nome }}</td>
                                <td class="num">{{ Formato::quantidade($linha->quantidade) }}</td>
                                <td class="num">{{ Formato::moeda($linha->bruto) }}</td>
                                <td class="num">{{ $linha->descontos->isZero() ? '—' : Formato::moeda($linha->descontos) }}</td>
                                <td class="num">{{ $linha->cortesias->isZero() ? '—' : Formato::moeda($linha->cortesias) }}</td>
                                <td class="num">{{ Formato::moeda($linha->faturamento) }}</td>
                                <td class="num">{{ Formato::moeda($linha->custo) }}</td>
                                <td class="num">{{ $linha->cmvTabela ? Formato::percentual($linha->cmvTabela) : '—' }}</td>
                                <td class="num">{{ $linha->cmvPraticado ? Formato::percentual($linha->cmvPraticado) : 'só cortesia' }}</td>
                                <td class="num">{{ $pontos($linha->diferenca()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Faturamento médio por dia, por hora"
            description="Hora do pagamento (mesa: quando a conta fechou). Média = faturamento da hora ÷ {{ $porHora['dias'] }} {{ $porHora['dias'] === 1 ? 'dia' : 'dias' }} com venda no período.">
            {{-- leitura da barra apontada (mouse, toque ou teclado): fica fora da rolagem, nunca é cortada --}}
            <div x-data="{ dica: '' }">
            <p class="olv-hora-leitura" x-text="dica || 'Passe o mouse ou toque numa barra para ver a hora.'">Passe o mouse ou toque numa barra para ver a hora.</p>
            <div class="olv-rolagem">
                <div style="min-width: {{ count($barras) * 22 }}px; max-width: {{ count($barras) * 58 }}px;">
                    <div class="olv-horas" role="img" aria-label="Faturamento médio por dia em cada hora; os valores estão na tabela abaixo">
                        @foreach ($barras as ['hora' => $hora, 'linha' => $linha])
                            @if ($linha)
                                @php($media = (float) (string) $linha['mediaPorDia'])
                                @php($dica = $hora.'h · '.Formato::moeda($linha['mediaPorDia']).' por dia · '.$linha['vendas'].' '.($linha['vendas'] === 1 ? 'atendimento' : 'atendimentos').' · ticket '.($linha['ticket'] ? Formato::moeda($linha['ticket']) : '—'))
                                <div class="olv-hora" tabindex="0" wire:key="hora-{{ $hora }}"
                                    x-on:mouseenter="dica = @js($dica)" x-on:focus="dica = @js($dica)" x-on:click="dica = @js($dica)" x-on:mouseleave="dica = ''" x-on:blur="dica = ''">
                                    <div class="olv-hora-barra" style="height: {{ $maiorMedia > 0 ? round($media / $maiorMedia * 100, 1) : 0 }}%;"></div>
                                    @if ($media == $maiorMedia)
                                        <span class="olv-hora-rotulo">{{ Formato::moeda($linha['mediaPorDia']) }}</span>
                                    @endif
                                </div>
                            @else
                                <div class="olv-hora" wire:key="hora-{{ $hora }}"></div>
                            @endif
                        @endforeach
                    </div>
                    <div class="olv-horas-eixo">
                        @foreach ($barras as ['hora' => $hora])
                            <span>{{ $hora }}h</span>
                        @endforeach
                    </div>
                </div>
            </div>
            </div>

            <div class="olv-rolagem" style="margin-top: 14px;">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Hora</th><th class="num">Atendimentos</th><th class="num">Faturamento</th><th class="num">Ticket médio</th><th class="num">Média por dia</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($porHora['linhas'] as $linha)
                            <tr>
                                <td>{{ str_pad($linha['hora'], 2, '0', STR_PAD_LEFT) }}h–{{ str_pad($linha['hora'] + 1, 2, '0', STR_PAD_LEFT) }}h</td>
                                <td class="num">{{ $linha['vendas'] }}</td>
                                <td class="num">{{ Formato::moeda($linha['faturamento']) }}</td>
                                <td class="num">{{ $linha['ticket'] ? Formato::moeda($linha['ticket']) : '—' }}</td>
                                <td class="num">{{ Formato::moeda($linha['mediaPorDia']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="olv-nota">Cortesia não conta como atendimento. Só aparecem as horas com venda.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
