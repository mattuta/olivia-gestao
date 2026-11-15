@php
    use App\Domain\Custos\StatusCmv;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    <style>
        .cardapio { font-size: 14px; color: #111; background: #fff; padding: 24px; border: 1px solid #ddd; border-radius: 8px; }
        .cardapio h2 { font-size: 20px; font-weight: 700; margin: 0 0 4px; }
        .cardapio h3 { font-size: 16px; font-weight: 700; margin: 20px 0 6px; }
        .cardapio .sub { color: #555; margin-bottom: 8px; }
        .cardapio table { width: 100%; border-collapse: collapse; }
        .cardapio th, .cardapio td { border-bottom: 1px solid #ddd; padding: 5px 6px; text-align: left; }
        .cardapio th { font-weight: 600; color: #555; font-size: 12px; }
        .cardapio .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .cardapio .acima { color: #b91c1c; }
        .cardapio .nota { color: #555; font-size: 12px; }
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, nav, header { display: none !important; }
            .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            .cardapio { border: none; padding: 0; }
            .cardapio section { break-inside: avoid; }
            body { background: #fff !important; }
        }
    </style>

    <div class="cardapio">
        <h2>Cardápio planejado</h2>

        @if ($erro)
            <p class="acima">{{ $erro }}</p>
        @elseif (! $resultado || $resultado->linhas() === [])
            <p>O rascunho está vazio. Monte o cardápio em "Planejar cardápio".</p>
        @else
            <div class="sub">
                Rascunho de {{ now()->format('d/m/Y') }} · {{ count($resultado->produtos()) }} produto(s)@if ($resultado->ideias()) + {{ count($resultado->ideias()) }} ideia(s) sem ficha @endif
                · CMV médio {{ $resultado->cmvMedio ? Formato::percentual($resultado->cmvMedio) : '—' }}
                (atual {{ $resultado->cmvMedioAtual ? Formato::percentual($resultado->cmvMedioAtual) : '—' }})
            </div>

            @foreach ($resultado->secoes as $secao)
                <section>
                    <h3>{{ $secao->nome }}</h3>
                    <table>
                        <thead>
                            <tr><th>Produto</th><th>Porção</th><th class="num">Preço</th><th class="num">Antes</th><th class="num">Custo</th><th class="num">CMV</th><th class="num">Margem</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($secao->linhas as $linha)
                                <tr>
                                    <td>{{ $linha->item->nome }} @if ($linha->entra()) <span class="nota">(novo)</span> @endif @if ($linha->item->ideia) <span class="nota">(ideia, sem ficha)</span> @endif</td>
                                    <td>{{ $linha->item->porcao ?? '' }}</td>
                                    <td class="num"><strong>{{ $linha->preco ? Formato::moeda($linha->preco) : '—' }}</strong></td>
                                    <td class="num nota">{{ $linha->mudaPreco && $linha->item->precoAtual ? Formato::moeda($linha->item->precoAtual) : '' }}</td>
                                    <td class="num">{{ $linha->custoADefinir() ? 'a definir' : Formato::moeda($linha->item->custoUnitario) }}</td>
                                    <td @class(['num', 'acima' => $linha->status === StatusCmv::AcimaDoAlvo])>{{ $linha->cmvPercentual ? Formato::percentual($linha->cmvPercentual) : '—' }}</td>
                                    <td class="num">{{ $linha->margemContribuicao ? Formato::moeda($linha->margemContribuicao) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach

            @if ($resultado->saem)
                <p class="nota" style="margin-top: 16px;">Saem do cardápio: {{ implode(', ', $resultado->saem) }}.</p>
            @endif
        @endif
    </div>
</x-filament-panels::page>
