@php
    use App\Support\Formato;
    use Brick\Math\BigDecimal;

    $categorias = collect($paginas)->pluck('categoria')->unique()->values();
@endphp

<style>
    .cardapio-a5 { display: flex; flex-direction: column; align-items: center; gap: 24px; }
    .cardapio-a5 .aviso { font-size: 13px; opacity: .75; max-width: 148mm; }
    /* folha A5 (148 × 210 mm); na tela, na mesma proporção. A direita fica livre para as abas */
    .cardapio-a5 .pagina { position: relative; width: 148mm; max-width: 100%; height: 210mm; box-sizing: border-box; padding: 12mm 22mm 26mm 12mm; background: #fff; color: #111; font-size: 12.5px; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }

    .cardapio-a5 .cabecalho { display: flex; align-items: center; gap: 8px; height: 10mm; margin-bottom: 7mm; }
    .cardapio-a5 .cabecalho img { display: block; height: 100%; width: auto; }
    .cardapio-a5 .cabecalho .janela { height: 115%; }

    .cardapio-a5 h2 { font-size: 22px; font-weight: 700; margin: 0 0 6mm; padding-bottom: 6px; border-bottom: 2px solid var(--olv-tinta, #152a52); color: var(--olv-tinta, #152a52); text-transform: uppercase; letter-spacing: 0.04em; }
    .cardapio-a5 h2 small { font-size: 11px; font-weight: 400; text-transform: none; letter-spacing: 0; color: #666; }

    .cardapio-a5 table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .cardapio-a5 td { padding: 5px 4px; border-bottom: 1px dotted #bbb; vertical-align: baseline; }
    .cardapio-a5 col.porcao { width: 22%; }
    .cardapio-a5 col.preco { width: 20%; }
    .cardapio-a5 .porcao-txt { color: #666; font-size: 11px; }
    .cardapio-a5 .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; font-weight: 700; }
    .cardapio-a5 tr.tipo td { padding-top: 10px; border-bottom: none; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--olv-azul, #3c60a9); }

    /* abas laterais: todas as categorias na borda direita; a da folha fica destacada e mais saliente */
    .cardapio-a5 .abas { position: absolute; top: 10mm; bottom: 20mm; right: 0; display: flex; flex-direction: column; align-items: flex-end; gap: 1.2mm; }
    .cardapio-a5 .aba { flex: 1; min-height: 0; width: 10mm; display: flex; align-items: center; justify-content: center; overflow: hidden; box-sizing: border-box; padding: 1mm 0.5mm; text-align: center; line-height: 1.1; border-radius: 3mm 0 0 3mm; background: var(--olv-creme, #efda83); color: var(--olv-tinta, #152a52); writing-mode: vertical-rl; font-size: 7.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .cardapio-a5 .aba.ativa { width: 13mm; background: var(--olv-azul, #3c60a9); color: #fff; font-size: 8.5px; }

    .cardapio-a5 .rodape { position: absolute; left: 0; right: 0; bottom: 0; height: 14mm; background: url('{{ asset('images/marca/rodape.jpg') }}') center / cover repeat-x; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    @media print {
        @page { size: A5; margin: 0; }
        .fi-sidebar, .fi-topbar, .fi-header, nav, header, .cardapio-a5 .aviso { display: none !important; }
        .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
        body { background: #fff !important; }
        .cardapio-a5 { display: block; }
        .cardapio-a5 .pagina { width: 148mm; max-width: none; border: none; border-radius: 0; break-after: page; }
        .cardapio-a5 .pagina:last-child { break-after: auto; }
    }
</style>

<div class="cardapio-a5">
    @if ($paginas === [])
        <p>Nenhum produto marcado como <strong>Cardápio</strong>. Ligue o sinal na ficha de cada produto que está no cardápio.</p>
    @else
        <p class="aviso">
            Uma folha A5 por categoria, com as abas na borda direita. Na impressão: papel <b>A5</b>, margens <b>nenhuma</b>, escala 100% e
            <b>Gráficos de plano de fundo</b> ligado. Impressora que não imprime até a borda corta uns milímetros das abas.
        </p>

        @foreach ($paginas as $pagina)
            <section class="pagina">
                <div class="cabecalho">
                    <img class="janela" src="{{ asset('images/marca/janela.svg') }}" alt="">
                    <img src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
                </div>

                <h2>{{ $pagina['categoria'] }} @if ($pagina['continua'])<small>(continuação)</small>@endif</h2>

                <table>
                    <colgroup><col><col class="porcao"><col class="preco"></colgroup>
                    @foreach ($pagina['linhas'] as $linha)
                        @if ($linha['tipo'])
                            <tr class="tipo"><td colspan="3">{{ $linha['tipo'] }}</td></tr>
                        @else
                            <tr>
                                <td>{{ $linha['produto']->nome }}</td>
                                <td class="porcao-txt">{{ $linha['produto']->porcao_descricao ?? '' }}</td>
                                <td class="num">{{ BigDecimal::of($linha['produto']->preco_venda)->isPositive() ? Formato::moeda($linha['produto']->preco_venda) : '—' }}</td>
                            </tr>
                        @endif
                    @endforeach
                </table>

                <div class="abas" aria-hidden="true">
                    @foreach ($categorias as $categoria)
                        <div @class(['aba', 'ativa' => $categoria === $pagina['categoria']])>{{ $categoria }}</div>
                    @endforeach
                </div>

                <div class="rodape"></div>
            </section>
        @endforeach
    @endif
</div>
