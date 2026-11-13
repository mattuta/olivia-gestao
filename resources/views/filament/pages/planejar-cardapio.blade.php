@php
    use App\Domain\Custos\StatusCmv;
    use App\Support\Formato;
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
        <x-filament::section heading="Resumo do rascunho" description="CMV médio = média simples dos CMV % dos itens (não ponderada pelas vendas). Custos das fichas vigentes hoje.">
            <div class="olv-cards">
                <div class="olv-card"><span>CMV médio do rascunho</span><strong>{{ $resultado->cmvMedio ? Formato::percentual($resultado->cmvMedio) : '—' }}</strong></div>
                <div class="olv-card"><span>CMV médio do cardápio atual</span><strong>{{ $resultado->cmvMedioAtual ? Formato::percentual($resultado->cmvMedioAtual) : '—' }}</strong></div>
                <div class="olv-card"><span>Produtos</span><strong>{{ count($resultado->linhas()) }}</strong></div>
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
                @if ($resultado->semPreco())
                    <li class="olv-acima"><strong>{{ $resultado->semPreco() }} produto(s) sem preço.</strong></li>
                @endif
            </ul>
        </x-filament::section>

        @foreach ($resultado->secoes as $secao)
            <x-filament::section
                :heading="$secao->nome"
                :description="collect([
                    $secao->cmvMedio ? 'CMV médio '.Formato::percentual($secao->cmvMedio) : null,
                    $secao->precoMinimo ? 'preços de '.Formato::moeda($secao->precoMinimo).' a '.Formato::moeda($secao->precoMaximo) : null,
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
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($secao->linhas as $linha)
                                @php($item = $linha->item)
                                <tr>
                                    <td>
                                        {{ $item->nome }}
                                        @if ($linha->entra()) <span class="olv-nota">(entra)</span> @endif
                                        @if ($item->custoIncompleto) <span class="olv-nota olv-acima">custo incompleto</span> @endif
                                    </td>
                                    <td class="num">{{ Formato::moeda($item->custoUnitario) }}</td>
                                    <td class="num">{{ $item->precoAtual ? Formato::moeda($item->precoAtual) : '—' }}</td>
                                    <td @class(['num', 'olv-ok' => $linha->mudaPreco])>{{ $linha->mudaPreco ? Formato::moeda($item->precoPlanejado) : '=' }}</td>
                                    <td @class(['num', 'olv-acima' => $linha->status === StatusCmv::AcimaDoAlvo])>{{ $linha->cmvPercentual ? Formato::percentual($linha->cmvPercentual) : 'sem preço' }}</td>
                                    <td class="num">{{ Formato::percentual($item->cmvAlvo) }}</td>
                                    <td class="num">{{ $linha->precoSugerido ? Formato::moeda($linha->precoSugerido) : '—' }}</td>
                                    <td class="num">{{ $linha->margemContribuicao ? Formato::moeda($linha->margemContribuicao) : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8">Nenhum produto nesta seção.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
