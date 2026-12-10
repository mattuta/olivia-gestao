@php
    use App\Support\Formato;
    use Brick\Math\BigDecimal;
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
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, nav, header { display: none !important; }
            .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            .cardapio { border: none; padding: 0; }
            .cardapio section { break-inside: avoid; }
            body { background: #fff !important; }
        }
    </style>

    <div class="cardapio">
        <h2>Cardápio</h2>
        <div class="sub">Olívia — Café e Ateliê</div>

        @if ($secoes->isEmpty())
            <p>Nenhum produto marcado como <strong>Cardápio</strong>. Ligue o sinal na ficha de cada produto que está no cardápio.</p>
        @else
            @foreach ($secoes as $categoria => $produtos)
                <section>
                    <h3>{{ $categoria }}</h3>
                    <table>
                        <thead>
                            <tr><th>Produto</th><th>Porção</th><th class="num">Preço</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($produtos as $produto)
                                <tr>
                                    <td>{{ $produto->nome }}</td>
                                    <td>{{ $produto->porcao_descricao ?? '' }}</td>
                                    <td class="num"><strong>{{ BigDecimal::of($produto->preco_venda)->isPositive() ? Formato::moeda($produto->preco_venda) : '—' }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach
        @endif
    </div>
</x-filament-panels::page>
