@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <div class="olv-filtros">
        <div>
            <label for="periodo">Período</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="periodo" wire:model.live="periodo">
                    <option value="">Selecione…</option>
                    @foreach ($periodos as $id => $nome)
                        <option value="{{ $id }}">{{ $nome }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        <x-filament::link :href="\App\Filament\Resources\PeriodosVenda\PeriodoVendaResource::getUrl('create')" icon="heroicon-o-plus">
            Novo período
        </x-filament::link>
    </div>

    @if (! $resultado)
        <x-filament::section>
            Nenhum período selecionado. Cadastre um período de venda com as quantidades vendidas (ou importe um CSV) para ver o CMV geral.
        </x-filament::section>
    @else
        <x-filament::section :heading="'CMV geral teórico — '.$periodoAtual->nome" :description="$periodoAtual->data_inicio->format('d/m/Y').' a '.$periodoAtual->data_fim->format('d/m/Y').' · custo e preço vigentes hoje'">
            <div class="olv-cards">
                <div class="olv-card"><span>CMV geral (pelo mix)</span><strong>{{ $resultado->cmvGeral ? Formato::percentual($resultado->cmvGeral) : '—' }}</strong></div>
                <div class="olv-card"><span>Faturamento</span><strong>{{ Formato::moeda($resultado->faturamentoTotal) }}</strong></div>
                <div class="olv-card"><span>Custo do mix</span><strong>{{ Formato::moeda($resultado->custoTotal) }}</strong></div>
                <div class="olv-card"><span>Margem total</span><strong>{{ Formato::moeda($resultado->margemTotal) }}</strong></div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Ranking por CMV" description="Produtos com pior CMV primeiro.">
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Produto</th><th class="num">Qtd.</th><th class="num">Custo un.</th><th class="num">Preço</th><th class="num">CMV</th><th class="num">% do faturamento</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rankingCmv as $linha)
                            <tr>
                                <td>{{ $linha->nome }}</td>
                                <td class="num">{{ Formato::quantidade($linha->quantidade) }}</td>
                                <td class="num">{{ Formato::moeda($linha->custoUnitario) }}</td>
                                <td class="num">{{ Formato::moeda($linha->precoVenda) }}</td>
                                <td class="num">{{ $linha->cmv ? Formato::percentual($linha->cmv) : '—' }}</td>
                                <td class="num">{{ $linha->participacaoFaturamento ? Formato::percentual($linha->participacaoFaturamento) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="Ranking por margem total" description="Quem mais contribui em R$ para pagar as contas fixas (faturamento − custo − taxas de venda).">
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Produto</th><th class="num">Qtd.</th><th class="num">Faturamento</th><th class="num">Custo</th><th class="num">Margem total</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rankingMargem as $linha)
                            <tr>
                                <td>{{ $linha->nome }}</td>
                                <td class="num">{{ Formato::quantidade($linha->quantidade) }}</td>
                                <td class="num">{{ Formato::moeda($linha->faturamento) }}</td>
                                <td class="num">{{ Formato::moeda($linha->custoTotal) }}</td>
                                <td class="num">{{ Formato::moeda($linha->margemTotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif

    <x-filament::section heading="CMV médio do cardápio">
        <div class="olv-cards">
            <div class="olv-card"><span>Média simples dos produtos ativos</span><strong>{{ $mediaCardapio ? Formato::percentual($mediaCardapio) : '—' }}</strong></div>
        </div>
        <p class="olv-nota">Indicador simples: <strong>não é ponderado</strong> pelas vendas. Para o CMV real do negócio, use o CMV geral pelo mix acima.</p>
    </x-filament::section>
</x-filament-panels::page>
