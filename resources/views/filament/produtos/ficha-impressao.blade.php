@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    <style>
        .ficha { font-size: 14px; color: #111; background: #fff; padding: 24px; border: 1px solid #ddd; border-radius: 8px; }
        .ficha h2 { font-size: 20px; font-weight: 700; margin: 0 0 4px; }
        .ficha .sub { color: #555; margin-bottom: 16px; }
        .ficha table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .ficha th, .ficha td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        .ficha th { background: #f3f3f3; font-weight: 600; }
        .ficha td.num, .ficha th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .ficha .total td { font-weight: 700; background: #fafafa; }
        .ficha .resumo { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0; margin-bottom: 16px; }
        .ficha .resumo div { border: 1px solid #ccc; padding: 8px; }
        .ficha .resumo span { display: block; color: #555; font-size: 12px; }
        .ficha .resumo strong { font-size: 16px; }
        .ficha .aviso { color: #92400e; background: #fef3c7; padding: 8px; border-radius: 4px; margin-bottom: 16px; }
        .ficha .acima { color: #b91c1c; }
        .ficha .ok { color: #15803d; }
        .ficha .preparo { white-space: pre-line; }
        @media (max-width: 640px) { .ficha .resumo { grid-template-columns: 1fr 1fr; } .ficha { padding: 12px; } }
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, .fi-page-header-main-ctn > .fi-header, nav, header { display: none !important; }
            .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            .ficha { border: none; padding: 0; }
            body { background: #fff !important; }
        }
    </style>

    <div class="ficha">
        <h2>{{ $produto->nome }}</h2>
        <div class="sub">
            {{ collect([$produto->categoria, $produto->porcao_descricao ? 'Porção: '.$produto->porcao_descricao : null, Formato::quantidade($produto->rendimento) !== '1' ? 'Rendimento: '.Formato::quantidade($produto->rendimento).' un' : null])->filter()->join(' · ') }}
        </div>

        @if ($erro)
            <div class="aviso">Não foi possível calcular: {{ $erro }}</div>
        @endif

        @if ($resultado)
            <table>
                <thead>
                    <tr>
                        <th>Componente</th>
                        <th class="num">Quantidade</th>
                        <th class="num">Custo unitário</th>
                        <th class="num">Custo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($resultado->linhas as $i => $linha)
                        <tr>
                            <td>
                                {{ $linha->nomeItem }}
                                @if ($linha->incompleto) <em>(sem custo)</em> @endif
                                @if ($linha->projetado) <em>(projetado)</em> @endif
                                @unless (\Brick\Math\BigDecimal::of($linha->componente->fatorCorrecao)->isEqualTo(1))
                                    <small>FC {{ Formato::quantidade($linha->componente->fatorCorrecao) }}</small>
                                @endunless
                            </td>
                            <td class="num">{{ Formato::quantidade($linha->componente->quantidade) }} {{ $linha->componente->unidade->value }}</td>
                            <td class="num">
                                @if ($linha->qtdBruta->isPositive())
                                    {{ Formato::moeda($linha->custoLinha->dividedBy($linha->qtdBruta, 6, \Brick\Math\RoundingMode::HalfUp), 6) }} / {{ $unidades[$i] }}
                                @endif
                            </td>
                            <td class="num">{{ Formato::moeda($linha->custoLinha) }}</td>
                        </tr>
                    @endforeach
                    @foreach ($produto->custosAdicionais as $adicional)
                        <tr>
                            <td>{{ $adicional->descricao }} @unless ($adicional->entra_no_cmv) <em>(fora do CMV)</em> @endunless</td>
                            <td class="num">—</td>
                            <td class="num">—</td>
                            <td class="num">{{ Formato::moeda($adicional->valor) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td colspan="3">Custo unitário</td>
                        <td class="num">{{ Formato::moeda($resultado->custoUnitario) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="resumo">
                <div><span>Preço de venda</span><strong>{{ Formato::moeda($resultado->precoVenda) }}</strong></div>
                <div>
                    <span>CMV (alvo {{ Formato::percentual($resultado->cmvAlvo) }})</span>
                    <strong class="{{ $resultado->status->value === 'acima_do_alvo' ? 'acima' : 'ok' }}">
                        {{ $resultado->cmvPercentual ? Formato::percentual($resultado->cmvPercentual) : '—' }} — {{ $resultado->status->rotulo() }}
                    </strong>
                </div>
                <div><span>Preço sugerido</span><strong>{{ $resultado->precoSugerido ? Formato::moeda($resultado->precoSugerido) : '—' }}</strong></div>
                <div><span>Margem de contribuição</span><strong>{{ Formato::moeda($resultado->margemContribuicao) }}</strong></div>
                <div><span>Markup</span><strong>{{ $resultado->markup ? Formato::numero($resultado->markup).'×' : '—' }}</strong></div>
                <div><span>Data</span><strong>{{ now()->format('d/m/Y') }}</strong></div>
            </div>

            @if ($resultado->incompleto)
                <div class="aviso">Custo incompleto: {{ implode(', ', $resultado->itensSemCusto) }} sem compra registrada (entra como R$ 0).</div>
            @endif
            @if ($resultado->itensProjetados !== [])
                <div class="aviso">Custo projetado: {{ implode(', ', $resultado->itensProjetados) }} ainda sem compra (entra pelo preço estimado).</div>
            @endif
        @endif

        @if ($produto->modo_preparo)
            <h3><strong>Modo de preparo / montagem</strong></h3>
            <p class="preparo">{{ $produto->modo_preparo }}</p>
        @endif
    </div>
</x-filament-panels::page>
