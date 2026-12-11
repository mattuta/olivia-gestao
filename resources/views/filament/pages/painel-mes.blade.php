@php
    use App\Support\Formato;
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
            <div class="olv-nota">
                {{ $tituloMes }}{{ $indices->numeroMes ? ' · mês '.$indices->numeroMes.' desde a abertura' : '' }}
                · {{ $p->diasAbertos }} dias abertos (já com feriados e exceções)
            </div>
        </div>
    </x-filament::section>

    @if (! $indices->somaParticipacoes->isEqualTo(1))
        <x-filament::section>
            <span class="olv-acima">As participações dos meios de pagamento somam {{ Formato::percentual($indices->somaParticipacoes) }}; deveriam somar 100%. A taxa média pode estar errada.</span>
        </x-filament::section>
    @endif

    @if (! $r->possivel)
        <x-filament::section heading="Ponto de equilíbrio impossível">
            <span class="olv-acima">
                Os custos variáveis somam {{ Formato::percentual($r->variaveis) }} do faturamento: não sobra margem de contribuição para pagar as contas fixas.
                Reduza o CMV, as perdas ou as taxas (ou suba os preços).
            </span>
        </x-filament::section>
    @else
        <x-filament::section heading="Quanto preciso vender">
            <div class="olv-cards">
                <div class="olv-card"><span>Ponto de equilíbrio (mês)</span><strong>{{ Formato::moeda($r->pontoEquilibrio) }}</strong></div>
                <div class="olv-card"><span>Meta do mês (com lucro de {{ Formato::moeda($p->lucroDesejado) }})</span><strong>{{ Formato::moeda($r->metaMes) }}</strong></div>
                <div class="olv-card"><span>Meta do dia (média)</span><strong>{{ $r->metaDia ? Formato::moeda($r->metaDia) : '—' }}</strong></div>
                <div class="olv-card"><span>Dia mínimo (empate)</span><strong>{{ $r->pontoEquilibrioDia ? Formato::moeda($r->pontoEquilibrioDia) : '—' }}</strong></div>
                <div class="olv-card"><span>Clientes por dia @if ($p->ticketMedio) (ticket {{ Formato::moeda($p->ticketMedio) }}) @endif</span><strong>{{ $r->clientesDia ?? '—' }}</strong></div>
                <div class="olv-card"><span>Custo fixo por dia aberto</span><strong>{{ $r->custoFixoPorDia ? Formato::moeda($r->custoFixoPorDia) : '—' }}</strong></div>
            </div>
            @if ($p->diasAbertos === 0)
                <p class="olv-nota">Nenhum dia aberto neste mês: confira os dias de funcionamento na configuração financeira.</p>
            @endif
        </x-filament::section>

        @if ($porDiaSemana->isNotEmpty())
            <x-filament::section heading="Meta por dia da semana" description="Meta do mês distribuída pelos pesos de cada dia.">
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead><tr><th>Dia</th><th class="num">Dias no mês</th><th class="num">Peso</th><th class="num">Meta do dia</th></tr></thead>
                        <tbody>
                            @foreach ($porDiaSemana as $linha)
                                <tr>
                                    <td>{{ $linha['nome'] }}</td>
                                    <td class="num">{{ $linha['quantidade'] }}</td>
                                    <td class="num">{{ Formato::quantidade($linha['peso']) }}</td>
                                    <td class="num">{{ $linha['meta'] ? Formato::moeda($linha['meta']) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        @if ($r->metaDia)
            <x-filament::section heading="A meta do dia na prática">
                @if ($traducao !== [])
                    {{ Formato::moeda($r->metaDia) }} ≈
                    {{ collect($traducao)->filter()->map(fn ($qtd, $nome) => $qtd.' × '.$nome)->join(' + ') }}
                    <p class="olv-nota">Pelo mix de vendas do período usado no CMV.</p>
                @elseif ($r->clientesDia)
                    {{ Formato::moeda($r->metaDia) }} ≈ {{ $r->clientesDia }} clientes de {{ Formato::moeda($p->ticketMedio) }}.
                    <p class="olv-nota">Escolha um período de venda na configuração financeira para ver a meta em produtos.</p>
                @else
                    <span class="olv-nota">Informe o ticket médio ou escolha um período de venda na configuração financeira.</span>
                @endif
            </x-filament::section>
        @endif
    @endif

    <x-filament::section heading="E se eu faturar…">
        <div class="olv-filtros">
            <div>
                <label for="faturamento">Faturamento do mês</label>
                <x-filament::input.wrapper prefix="R$">
                    <x-filament::input id="faturamento" type="number" step="0.01" placeholder="{{ $r->metaMes ? (string) $r->metaMes->toScale(2, Brick\Math\RoundingMode::HalfUp) : '' }}" wire:model.live.debounce.500ms="faturamento" />
                </x-filament::input.wrapper>
            </div>
            @if ($usaMeta && $faturamentoSimulado)
                <div class="olv-nota">Vazio = usa a meta do mês.</div>
            @endif
        </div>
        @if ($faturamentoSimulado)
            <div class="olv-cards" style="margin-top: 12px;">
                <div class="olv-card"><span>Lucro projetado</span><strong class="{{ $lucro->isNegative() ? 'olv-acima' : 'olv-ok' }}">{{ Formato::moeda($lucro) }}</strong></div>
                <div class="olv-card"><span>Margem de segurança</span><strong>{{ $margemSeguranca ? Formato::percentual($margemSeguranca) : '—' }}</strong></div>
                <div class="olv-card"><span>Payback de {{ Formato::moeda($investimento) }}</span><strong>{{ $payback ? Formato::numero($payback, 1).' meses' : 'não se paga' }}</strong><div class="olv-nota">pelo caixa: lucro + depreciação ({{ Formato::moeda($depreciacao) }})</div></div>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Custos variáveis">
        <table class="olv-tabela">
            <tbody>
                <tr><td>CMV <span class="olv-nota">({{ $indices->origemCmv }})</span></td><td class="num">{{ Formato::percentual($p->cmv) }}</td></tr>
                <tr><td>Taxa média de recebimento</td><td class="num">{{ Formato::percentual($p->taxaMedia, 2) }}</td></tr>
                <tr><td>Perdas / desperdício</td><td class="num">{{ Formato::percentual($p->perdas) }}</td></tr>
                <tr><td>Outros variáveis</td><td class="num">{{ Formato::percentual($p->outrosVariaveis) }}</td></tr>
                <tr><th>Total variáveis</th><th class="num">{{ Formato::percentual($r->variaveis) }}</th></tr>
                <tr><th>Margem de contribuição</th><th class="num {{ $r->possivel ? 'olv-ok' : 'olv-acima' }}">{{ Formato::percentual($r->mc) }}</th></tr>
            </tbody>
        </table>
    </x-filament::section>

    <x-filament::section heading="Custos fixos do mês" description="Peso de cada conta sobre a meta do mês (aluguel ideal abaixo de 10–15%).">
        @if ($indices->custosFixos->linhas === [])
            Nenhuma conta fixa vigente neste mês.
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead><tr><th>Conta</th><th>Categoria</th><th class="num">Valor no mês</th><th class="num">% da meta</th></tr></thead>
                    <tbody>
                        @foreach ($indices->custosFixos->linhas as $linha)
                            <tr>
                                <td>{{ $linha->nome }}</td>
                                <td>{{ $linha->categoria ?? '—' }}</td>
                                <td class="num">{{ Formato::moeda($linha->valorMensal) }}</td>
                                <td class="num">{{ $r->metaMes?->isPositive() ? Formato::percentual($linha->valorMensal->dividedBy($r->metaMes, 10, Brick\Math\RoundingMode::HalfUp)) : '—' }}</td>
                            </tr>
                        @endforeach
                        <tr><th colspan="2">Total</th><th class="num">{{ Formato::moeda($r->custosFixos) }}</th><th></th></tr>
                    </tbody>
                </table>
            </div>
        @endif
        @if ($contasDuplicadas !== [])
            <p class="olv-acima" style="font-size: 13px; margin-top: 8px;">O custo da equipe está nas metas, e estas contas fixas de Pessoas também: {{ implode(', ', $contasDuplicadas) }}. Se forem da mesma equipe, desative-as em Contas fixas para não contar duas vezes.</p>
        @endif
        @if ($indices->custosFixos->eventuais->isPositive())
            <p class="olv-nota">Contas eventuais no mês: {{ Formato::moeda($indices->custosFixos->eventuais) }} (fora da meta e do ponto de equilíbrio).</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
