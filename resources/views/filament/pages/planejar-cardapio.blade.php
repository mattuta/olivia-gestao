@php
    use App\Domain\Custos\StatusCmv;
    use App\Support\Formato;
    use Carbon\CarbonImmutable;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <form wire:submit="salvar" style="display: grid; gap: 12px;">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit">Salvar rascunho</x-filament::button>
        </div>
    </form>

    @if ($erro)
        <x-filament::section>
            <span class="olv-acima">{{ $erro }}</span>
        </x-filament::section>
    @elseif ($resultado)
        <x-filament::section heading="Resumo do rascunho" description="CMV médio = média simples dos CMV % dos itens (não ponderada pelas vendas). Custos das fichas vigentes hoje; ideias pelo custo estimado.">
            <div class="olv-cards">
                <div class="olv-card"><span>CMV médio do rascunho</span><strong>{{ $resultado->cmvMedio ? Formato::percentual($resultado->cmvMedio) : '—' }}</strong></div>
                <div class="olv-card"><span>CMV médio do cardápio atual</span><strong>{{ $resultado->cmvMedioAtual ? Formato::percentual($resultado->cmvMedioAtual) : '—' }}</strong></div>
                <div class="olv-card"><span>Produtos</span><strong>{{ count($resultado->produtos()) }}</strong></div>
                @if ($ideias = $resultado->ideias())
                    <div class="olv-card"><span>Ideias (sem ficha)</span><strong>{{ count($ideias) }}</strong></div>
                @endif
                <div class="olv-card"><span>Acima do alvo</span><strong @class(['olv-acima' => $resultado->acimaDoAlvo() > 0])>{{ $resultado->acimaDoAlvo() }}</strong></div>
                <div class="olv-card"><span>Preços alterados</span><strong>{{ count($resultado->precosAlterados()) }}</strong></div>
            </div>
            <ul style="list-style: disc; padding-left: 1.25rem; margin-top: 12px; font-size: 14px;">
                @if ($entram = $resultado->entram())
                    <li><strong>Entram</strong> (inativos hoje): {{ collect($entram)->map(fn ($l) => $l->item->nome)->join(', ') }}.</li>
                @endif
                @if ($resultado->saem)
                    <li><strong>Saem</strong> (ativos hoje fora do rascunho): {{ implode(', ', $resultado->saem) }}.</li>
                @endif
                @if ($ideias)
                    <li><strong>Ideias</strong> não entram no cardápio ao aplicar: use "Criar ficha" em cada uma. {{ collect($ideias)->map(fn ($l) => $l->item->nome)->join(', ') }}.</li>
                @endif
                @if ($resultado->semPreco())
                    <li class="olv-acima"><strong>{{ $resultado->semPreco() }} item(ns) sem preço.</strong></li>
                @endif
            </ul>
        </x-filament::section>

        @php($mix = $resultado->mix)
        <x-filament::section heading="Mix estimado (por dia)" description="Com as vendas por dia de cada item: CMV ponderado pelas quantidades (como o CMV geral) e margem já descontando taxa média, perdas e outros variáveis (como nas metas).">
            @if ($mix->vazio())
                Preencha <strong>Vendas por dia</strong> nos itens para ver o faturamento, o CMV ponderado e quanto da meta o cardápio cobre.
            @else
                <div class="olv-cards">
                    <div class="olv-card"><span>Faturamento por dia</span><strong>{{ Formato::moeda($mix->faturamento) }}</strong></div>
                    <div class="olv-card"><span>CMV do mix (ponderado)</span><strong>{{ Formato::percentual($mix->cmv) }}</strong></div>
                    <div class="olv-card"><span>Margem de contribuição por dia</span><strong>{{ Formato::moeda($mix->margemContribuicao) }}</strong></div>
                    <div class="olv-card"><span>Margem de contribuição %</span><strong>{{ $mix->mcPercentual ? Formato::percentual($mix->mcPercentual) : '—' }}</strong></div>
                    @if ($projecao)
                        <div class="olv-card">
                            <span>Cobre da meta do dia ({{ $projecao->metaDia ? Formato::moeda($projecao->metaDia) : 'sem meta' }})</span>
                            <strong @class(['olv-ok' => $projecao->cobertura?->isGreaterThanOrEqualTo(1), 'olv-acima' => $projecao->cobertura?->isLessThan(1)])>{{ $projecao->cobertura ? Formato::percentual($projecao->cobertura) : '—' }}</strong>
                        </div>
                    @endif
                </div>

                @if ($projecao && $mesReferencia)
                    <h3 style="font-weight: 600; margin-top: 16px;">
                        No mês ({{ Formato::mes(CarbonImmutable::create($mesReferencia->ano, $mesReferencia->mes, 1)) }}, {{ $projecao->diasAbertos }} dias abertos)
                    </h3>
                    <div class="olv-cards" style="margin-top: 8px;">
                        <div class="olv-card"><span>Faturamento</span><strong>{{ Formato::moeda($projecao->faturamentoMes) }}</strong></div>
                        <div class="olv-card"><span>Margem de contribuição</span><strong>{{ Formato::moeda($projecao->margemMes) }}</strong></div>
                        <div class="olv-card"><span>Custos fixos</span><strong>{{ Formato::moeda($projecao->custosFixos) }}</strong></div>
                        <div class="olv-card"><span>Resultado (lucro)</span><strong @class(['olv-ok' => ! $projecao->resultadoMes->isNegative(), 'olv-acima' => $projecao->resultadoMes->isNegative()])>{{ Formato::moeda($projecao->resultadoMes) }}</strong></div>
                    </div>
                @endif

                <p class="olv-nota" style="margin-top: 12px;">
                    {{ Formato::quantidade($mix->quantidade) }} unidades por dia.
                    Média simples do rascunho: {{ $resultado->cmvMedio ? Formato::percentual($resultado->cmvMedio) : '—' }}; o CMV do mix pesa mais o que vende mais.
                    @if ($mix->foraDoMix)
                        <span class="olv-acima">{{ $mix->foraDoMix }} item(ns) com vendas por dia ficaram fora do mix (sem preço ou com custo a definir).</span>
                    @endif
                </p>
            @endif
        </x-filament::section>

        @foreach ($resultado->secoes as $secao)
            <x-filament::section
                :heading="$secao->nome"
                :description="collect([
                    $secao->cmvMedio ? 'CMV médio '.Formato::percentual($secao->cmvMedio) : null,
                    $secao->precoMinimo ? 'preços de '.Formato::moeda($secao->precoMinimo).' a '.Formato::moeda($secao->precoMaximo) : null,
                    $secao->mix->vazio() ? null : 'mix: '.Formato::moeda($secao->mix->faturamento).'/dia, CMV '.Formato::percentual($secao->mix->cmv),
                ])->filter()->join(' · ')">
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th class="num">Custo</th>
                                <th class="num">Preço atual</th>
                                <th class="num">Preço planejado</th>
                                <th class="num">CMV</th>
                                <th class="num">Alvo</th>
                                <th class="num">Preço sugerido</th>
                                <th class="num">Margem</th>
                                <th class="num">Por dia</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($secao->linhas as $linha)
                                @php($item = $linha->item)
                                <tr>
                                    <td>
                                        {{ $item->nome }}
                                        @if ($item->ideia) <span class="olv-nota">(ideia)</span> @endif
                                        @if ($linha->entra()) <span class="olv-nota">(entra)</span> @endif
                                        @if ($item->custoIncompleto) <span class="olv-nota olv-acima">custo incompleto</span> @endif
                                    </td>
                                    <td class="num">
                                        @if ($linha->custoADefinir())
                                            <span class="olv-nota">a definir</span>
                                        @else
                                            {{ Formato::moeda($item->custoUnitario) }}@if ($item->ideia) <span class="olv-nota">(estimado)</span>@endif
                                        @endif
                                    </td>
                                    <td class="num">{{ $item->precoAtual ? Formato::moeda($item->precoAtual) : '—' }}</td>
                                    <td @class(['num', 'olv-ok' => $linha->mudaPreco])>
                                        @if ($item->ideia)
                                            {{ $item->precoPlanejado ? Formato::moeda($item->precoPlanejado) : '—' }}
                                        @else
                                            {{ $linha->mudaPreco ? Formato::moeda($item->precoPlanejado) : '=' }}
                                        @endif
                                    </td>
                                    <td @class(['num', 'olv-acima' => $linha->status === StatusCmv::AcimaDoAlvo])>
                                        {{ match (true) {
                                            $linha->custoADefinir() => 'custo a definir',
                                            $linha->cmvPercentual === null => 'sem preço',
                                            default => Formato::percentual($linha->cmvPercentual),
                                        } }}
                                    </td>
                                    <td class="num">{{ Formato::percentual($item->cmvAlvo) }}</td>
                                    <td class="num">{{ $linha->precoSugerido ? Formato::moeda($linha->precoSugerido) : '—' }}</td>
                                    <td class="num">{{ $linha->margemContribuicao ? Formato::moeda($linha->margemContribuicao) : '—' }}</td>
                                    <td @class(['num', 'olv-acima' => $linha->foraDoMix()])>{{ $linha->quantidadeDia ? Formato::quantidade($linha->quantidadeDia) : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9">Nenhum item nesta seção.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
