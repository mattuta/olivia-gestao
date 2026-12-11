@php
    use App\Support\Formato;
    use Brick\Math\BigDecimal;
@endphp

<x-filament-panels::page>
    <style>
        .livreto-mes { display: flex; align-items: center; gap: 8px; font-size: 14px; }
        .livreto-mes select { border: var(--olv-borda, 1px solid #ccc); border-radius: var(--olv-raio, 6px); padding: 4px 28px 4px 8px; background-color: #fff; }

        .livreto { display: flex; flex-direction: column; align-items: center; gap: 24px; }
        /* folha A5 (148 × 210 mm); na tela, na mesma proporção */
        .livreto .pagina { position: relative; width: 148mm; max-width: 100%; min-height: 210mm; box-sizing: border-box; padding: 14mm 12mm 26mm; background: #fff; color: #111; font-size: 11.5px; line-height: 1.45; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
        .livreto h2 { font-size: 22px; font-weight: 700; margin: 0; color: var(--olv-tinta, #152a52); }
        .livreto h3 { font-size: 15px; font-weight: 700; margin: 0; color: var(--olv-tinta, #152a52); }
        .livreto h4 { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--olv-azul, #3c60a9); margin: 14px 0 4px; }
        .livreto p { margin: 0 0 6px; white-space: pre-line; }
        .livreto .subtitulo { font-style: italic; color: #555; margin-top: 2px; }
        .livreto .faixa-titulo { border-bottom: 2px solid var(--olv-tinta, #152a52); padding-bottom: 6px; margin-bottom: 10px; }

        .livreto .cabecalho { display: flex; align-items: center; gap: 8px; height: 11mm; margin-bottom: 8mm; }
        .livreto .cabecalho img { display: block; height: 100%; width: auto; }
        .livreto .cabecalho .janela { height: 115%; }
        .livreto .rodape { position: absolute; left: 0; right: 0; bottom: 0; height: 16mm; background: url('{{ asset('images/marca/rodape.jpg') }}') center / cover repeat-x; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        /* capa */
        .livreto .capa { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 10mm; }
        .livreto .capa .janela { height: 48mm; width: auto; }
        .livreto .capa .logo { height: 22mm; width: auto; }
        .livreto .capa .titulo { font-size: 20px; font-weight: 700; letter-spacing: 0.04em; color: var(--olv-tinta, #152a52); }
        .livreto .capa .mes { font-size: 13px; text-transform: uppercase; letter-spacing: 0.15em; color: var(--olv-azul, #3c60a9); }

        /* características e ficha do café: rótulo + valor */
        .livreto dl { display: grid; grid-template-columns: max-content 1fr; gap: 2px 10px; margin: 0; }
        .livreto dt { font-weight: 700; color: #444; }
        .livreto dd { margin: 0; }

        .livreto .cafe { padding: 8px 0 10px; border-bottom: 1px dashed #bbb; break-inside: avoid; }
        .livreto .cafe .notas { font-weight: 600; color: var(--olv-marinho, #294984); margin: 2px 0 6px; }
        .livreto .cafe .pontos { float: right; font-size: 11px; font-weight: 700; border: 1.5px solid var(--olv-tinta, #152a52); border-radius: 999px; padding: 1px 8px; }
        .livreto .servido { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .livreto .servido td { padding: 3px 0; border-bottom: 1px solid #eee; }
        .livreto .servido .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; font-weight: 700; }

        /* foto do método: faixa deitada abaixo do título */
        .livreto .foto { display: block; width: 100%; height: 45mm; object-fit: cover; border: 2px solid var(--olv-tinta, #152a52); border-radius: 6px; margin-bottom: 4px; }
        .livreto .foto-vazia { display: flex; align-items: center; justify-content: center; height: 45mm; border: 2px dashed #bbb; border-radius: 6px; color: #888; font-size: 12px; margin-bottom: 4px; }

        @media print {
            .livreto .foto-vazia { display: none; }
            @page { size: A5; margin: 0; }
            .fi-sidebar, .fi-topbar, .fi-header, nav, header, .livreto-mes { display: none !important; }
            .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            body { background: #fff !important; }
            .livreto { display: block; }
            .livreto .pagina { width: 148mm; max-width: none; border: none; border-radius: 0; break-after: page; }
            .livreto .pagina:last-child { break-after: auto; }
        }
    </style>

    <label class="livreto-mes">
        Mês dos cafés:
        <select wire:model.live="mes">
            @foreach ($meses as $valor => $rotulo)
                <option value="{{ $valor }}">{{ $rotulo }}</option>
            @endforeach
        </select>
    </label>

    <div class="livreto">
        {{-- capa --}}
        <section class="pagina capa">
            <img class="janela" src="{{ asset('images/marca/janela.svg') }}" alt="">
            <img class="logo" src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
            <div class="titulo">Métodos &amp; cafés especiais</div>
            <div class="mes">{{ $rotuloMes }}</div>
            <div class="rodape"></div>
        </section>

        {{-- experiências do mês --}}
        <section class="pagina">
            <div class="cabecalho">
                <img class="janela" src="{{ asset('images/marca/janela.svg') }}" alt="">
                <img src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
            </div>
            <div class="faixa-titulo">
                <h2>Experiências do mês</h2>
                <div class="subtitulo">{{ $rotuloMes }}</div>
            </div>

            @forelse ($cafes as $cafe)
                <div class="cafe">
                    @if ($cafe->pontuacao !== null)
                        {{-- 87 → 87,0; 84.25 → 84,25 --}}
                        <span class="pontos">{{ Formato::numero($cafe->pontuacao, max(1, BigDecimal::of($cafe->pontuacao)->strippedOfTrailingZeros()->getScale())) }} pts</span>
                    @endif
                    <h3>{{ $cafe->nome }}</h3>
                    @if (filled($cafe->notas))
                        <div class="notas">{{ $cafe->notas }}</div>
                    @endif
                    @if ($cafe->ficha() !== [])
                        <dl>
                            @foreach ($cafe->ficha() as $rotulo => $valor)
                                <dt>{{ $rotulo }}</dt><dd>{{ $valor }}</dd>
                            @endforeach
                        </dl>
                    @endif
                    @if (filled($cafe->descricao))
                        <p style="margin-top: 6px">{{ $cafe->descricao }}</p>
                    @endif
                    @if ($cafe->experiencias->isNotEmpty())
                        <h4>Servido em</h4>
                        <table class="servido">
                            @foreach ($cafe->experiencias as $experiencia)
                                <tr>
                                    <td>{{ $experiencia->metodo->nome }}</td>
                                    <td class="num">{{ $experiencia->produto !== null && BigDecimal::of($experiencia->produto->preco_venda ?? '0')->isPositive() ? Formato::moeda($experiencia->produto->preco_venda) : '' }}</td>
                                </tr>
                            @endforeach
                        </table>
                    @endif
                </div>
            @empty
                <p>Nenhum café cadastrado em {{ $rotuloMes }}. Cadastre em <strong>Cafés do mês</strong>.</p>
            @endforelse
            <div class="rodape"></div>
        </section>

        {{-- uma página por método --}}
        @foreach ($metodos as $metodo)
            <section class="pagina">
                <div class="cabecalho">
                    <img class="janela" src="{{ asset('images/marca/janela.svg') }}" alt="">
                    <img src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
                </div>
                <div class="faixa-titulo">
                    <h2>{{ $metodo->nome }}</h2>
                    @if (filled($metodo->subtitulo))
                        <div class="subtitulo">{{ $metodo->subtitulo }}</div>
                    @endif
                </div>

                @if ($metodo->urlFoto() !== null)
                    <img class="foto" src="{{ $metodo->urlFoto() }}" alt="{{ $metodo->nome }}">
                @else
                    <div class="foto-vazia">Espaço da foto: adicione em Métodos de café (não sai na impressão)</div>
                @endif

                @if (filled($metodo->descricao))
                    <h4>Como é feito</h4>
                    <p>{{ $metodo->descricao }}</p>
                @endif
                @if ($metodo->caracteristicas() !== [])
                    <h4>Características</h4>
                    <dl>
                        @foreach ($metodo->caracteristicas() as $rotulo => $valor)
                            <dt>{{ $rotulo }}</dt><dd>{{ $valor }}</dd>
                        @endforeach
                    </dl>
                @endif
                @if (filled($metodo->historia))
                    <h4>História</h4>
                    <p>{{ $metodo->historia }}</p>
                @endif
                <div class="rodape"></div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
