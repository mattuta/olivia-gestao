@php
    use App\Support\Formato;

    /** @var ?\App\Domain\Custos\Composicao $composicao */
    $cores = ['#b45309', '#e9c46a', '#60a5fa', '#34d399', '#f472b6', '#a78bfa', '#fb923c', '#2dd4bf', '#f87171', '#94a3b8'];
    $cor = fn (int $i) => $cores[$i % count($cores)];
    $largura = fn ($fracao) => (string) $fracao->multipliedBy(100)->toScale(2, \Brick\Math\RoundingMode::HalfUp);
    $qtd = fn ($fatia) => $fatia->componente === null
        ? 'adicional'
        : Formato::quantidade($fatia->componente->quantidade).' '.$fatia->componente->unidade->value;

    $barras = [];
    if ($composicao !== null && $composicao->custoTotal->isPositive()) {
        $barras['custo'] = 'Composição do custo';
    }
    if ($composicao?->unidadeComum !== null && $composicao->quantidadeTotal?->isPositive()) {
        $barras['quantidade'] = 'Composição em '.$composicao->unidadeComum->value;
    }
@endphp

<div class="olv-resumo">
    <style>
        .olv-resumo { display: flex; flex-direction: column; gap: 18px; font-size: 13px; }
        .olv-resumo-titulo { font-size: 11px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; opacity: .65; margin-bottom: 6px; }
        .olv-resumo-barra { display: flex; gap: 2px; height: 18px; border-radius: 6px; overflow: hidden; background: rgba(127, 127, 127, .15); }
        .olv-resumo-barra span { display: block; height: 100%; min-width: 3px; }
        .olv-resumo-legenda { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 8px; line-height: 1.4; }
        .olv-resumo-legenda li { display: flex; align-items: center; gap: 5px; }
        .olv-resumo-legenda i { display: inline-block; width: 10px; height: 10px; border-radius: 2px; flex: none; }
        .olv-resumo-legenda b { font-variant-numeric: tabular-nums; }
        .olv-resumo-legenda em { font-style: normal; opacity: .6; font-variant-numeric: tabular-nums; }
        .olv-resumo-numeros { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 12px; }
        .olv-resumo-numeros span { display: block; font-size: 12px; opacity: .65; }
        .olv-resumo-numeros strong { font-size: 17px; font-variant-numeric: tabular-nums; }
        .olv-resumo-aviso { color: #d97706; }
    </style>

    @if ($mensagem)
        <p style="opacity: .7;">{{ $mensagem }}</p>
    @endif

    @foreach ($barras as $tipo => $titulo)
        <div>
            <div class="olv-resumo-titulo">{{ $titulo }}</div>
            <div class="olv-resumo-barra">
                @foreach ($composicao->fatias as $i => $fatia)
                    @php $fracao = $tipo === 'custo' ? $fatia->fracaoCusto : $fatia->fracaoQuantidade; @endphp
                    @if ($fracao?->isPositive())
                        <span style="width: {{ $largura($fracao) }}%; background: {{ $cor($i) }};" title="{{ $fatia->nome }} · {{ Formato::percentual($fracao) }}"></span>
                    @endif
                @endforeach
            </div>
            <ul class="olv-resumo-legenda">
                @foreach ($composicao->fatias as $i => $fatia)
                    @php $fracao = $tipo === 'custo' ? $fatia->fracaoCusto : $fatia->fracaoQuantidade; @endphp
                    @continue($fracao === null)
                    <li>
                        <i style="background: {{ $cor($i) }};"></i>
                        {{ $fatia->nome }}
                        <b>{{ $tipo === 'custo' ? Formato::moeda($fatia->custo, 4) : $qtd($fatia) }}</b>
                        <em>{{ Formato::percentual($fracao) }}</em>
                        @if ($tipo === 'custo' && $fatia->incompleto)
                            <em class="olv-resumo-aviso">sem custo</em>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    @if ($indicadores !== [])
        <div class="olv-resumo-numeros">
            @foreach ($indicadores as $indicador)
                <div>
                    <span>{{ $indicador['rotulo'] }}</span>
                    @if ($indicador['cor'] ?? null)
                        <x-filament::badge :color="$indicador['cor']" style="display: inline-flex;">{{ $indicador['valor'] }}</x-filament::badge>
                    @else
                        <strong>{{ $indicador['valor'] }}</strong>
                    @endif
                    @if ($indicador['nota'] ?? null)
                        <span>{{ $indicador['nota'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @foreach ($avisos as $aviso)
        <p class="olv-resumo-aviso">{{ $aviso }}</p>
    @endforeach
</div>
