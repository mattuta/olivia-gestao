@php
    use App\Support\Formato;
    use Brick\Math\BigDecimal;
@endphp

<x-filament-panels::page>
@if ($formato === 'a5')
    @include('filament.pages.cardapio-loja-a5')
@else
    <style>
        .cardapio { font-size: 14px; color: #111; background: #fff; padding: 24px 24px 0; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
        .cardapio h2 { font-size: 20px; font-weight: 700; margin: 0 0 4px; }
        .cardapio h3 { font-size: 16px; font-weight: 700; margin: 20px 0 6px; }
        .cardapio table { width: 100%; border-collapse: collapse; }
        .cardapio .itens th, .cardapio .itens td { border-bottom: 1px solid #ddd; padding: 5px 6px; text-align: left; }
        .cardapio .itens th { font-weight: 600; color: #555; font-size: 12px; }
        .cardapio .itens { table-layout: fixed; }
        .cardapio .itens .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        /* mesmas larguras em todas as seções, para os preços ficarem alinhados na folha */
        .cardapio .itens col.produto { width: 60%; }
        .cardapio .itens col.porcao { width: 22%; }
        .cardapio .itens tr.tipo td { padding-top: 12px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--olv-azul, #3c60a9); }
        .cardapio .folha > * > tr > td { padding: 0; }

        /* cabeçalho: janela + logo, como na barra do sistema */
        .cardapio .cabecalho { display: flex; align-items: center; gap: 12px; height: 56px; padding-bottom: 12px; margin-bottom: 16px; border-bottom: 2px solid var(--olv-tinta, #152a52); }
        .cardapio .cabecalho img { display: block; height: 100%; width: auto; }
        .cardapio .cabecalho .janela { height: 115%; }

        /* rodapé: faixa com a estampa da marca (docs/rodape.png) */
        .cardapio .rodape { height: 64px; margin: 24px -24px 0; background: url('{{ asset('images/marca/rodape.jpg') }}') center / cover repeat-x; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .cardapio .rodape-espaco { display: none; }

        @media print {
            @page { size: A4; margin: 0; }
            .fi-sidebar, .fi-topbar, .fi-header, nav, header { display: none !important; }
            .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            body { background: #fff !important; }
            .cardapio { border: none; border-radius: 0; padding: 0 15mm; overflow: visible; }
            .cardapio section { break-inside: avoid; }
            /* o thead se repete em cada folha; o espaço do tfoot impede o texto de passar por baixo da faixa fixa */
            .cardapio .cabecalho { height: 16mm; margin-top: 12mm; }
            .cardapio .rodape-espaco { display: block; height: 30mm; }
            .cardapio .rodape { position: fixed; left: 0; right: 0; bottom: 0; height: 20mm; margin: 0; }
        }
    </style>

    <div class="cardapio">
        <table class="folha">
            <thead>
                <tr><td>
                    <div class="cabecalho">
                        <img class="janela" src="{{ asset('images/marca/janela.svg') }}" alt="">
                        <img src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
                    </div>
                </td></tr>
            </thead>
            <tfoot>
                <tr><td><div class="rodape-espaco"></div></td></tr>
            </tfoot>
            <tbody>
                <tr><td>
                    <h2>Cardápio</h2>

                    @if ($secoes->isEmpty())
                        <p>Nenhum produto marcado como <strong>Cardápio</strong>. Ligue o sinal na ficha de cada produto que está no cardápio.</p>
                    @else
                        @foreach ($secoes as $categoria => $grupos)
                            <section>
                                <h3>{{ $categoria }}</h3>
                                <table class="itens">
                                    <colgroup><col class="produto"><col class="porcao"><col></colgroup>
                                    <thead>
                                        <tr><th>Produto</th><th></th><th class="num">Preço</th></tr>
                                    </thead>
                                    @foreach ($grupos as $tipo => $produtos)
                                        <tbody>
                                            {{-- subtítulo só quando a categoria tem mais de um grupo (subcategorias, ou unidades e porções) --}}
                                            @if ($grupos->count() > 1 && $tipo !== '')
                                                <tr class="tipo"><td colspan="3">{{ $tipo }}</td></tr>
                                            @endif
                                            @foreach ($produtos as $produto)
                                                <tr>
                                                    <td>{{ $produto->nome }}</td>
                                                    <td>{{ $produto->porcao_descricao ?? '' }}</td>
                                                    <td class="num"><strong>{{ BigDecimal::of($produto->preco_venda)->isPositive() ? Formato::moeda($produto->preco_venda) : '—' }}</strong></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    @endforeach
                                </table>
                            </section>
                        @endforeach
                    @endif
                </td></tr>
            </tbody>
        </table>

        <div class="rodape"></div>
    </div>
@endif
</x-filament-panels::page>
