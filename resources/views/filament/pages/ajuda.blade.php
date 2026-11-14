@php
    use App\Filament\Pages\Ajuda;
@endphp

<x-filament-panels::page>
    <style>
        .olv-manual { max-width: 760px; }
        .olv-manual h2 { scroll-margin-top: 80px; }
        .olv-manual h3 { scroll-margin-top: 80px; }
        .olv-manual table, .olv-manual pre { display: block; overflow-x: auto; }
        .olv-indice a { text-decoration: none; }
        .olv-indice a:hover { text-decoration: underline; }
        .olv-indice .atual { font-weight: 700; }
        .olv-ajuda { display: grid; gap: 16px; align-items: start; }
        @media (min-width: 1024px) { .olv-ajuda { grid-template-columns: 280px minmax(0, 1fr); } }
    </style>

    <div class="olv-ajuda">
        <x-filament::section heading="Capítulos">
            <ol class="olv-indice" style="display: grid; gap: 6px; list-style: decimal; padding-left: 20px;">
                @foreach ($capitulos as $slug => $titulo)
                    <li>
                        <a href="{{ Ajuda::getUrl(['capitulo' => $slug]) }}" @class(['atual' => $slug === $capitulo])>{{ $titulo }}</a>
                        @if ($slug === $capitulo && $secoes !== [])
                            <ul style="margin: 4px 0 0 4px; display: grid; gap: 2px; font-size: 13px;">
                                @foreach ($secoes as $ancora => $secao)
                                    <li><a href="#{{ $ancora }}">{{ $secao }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-filament::section>

        <x-filament::section>
            @if ($html)
                <div class="fi-prose olv-manual">{!! $html !!}</div>
            @else
                <div class="fi-prose olv-manual">
                    <p>Este é o manual do sistema da Olívia. Escolha um capítulo ao lado.</p>
                    @if ($dono)
                        <p>Para começar, leia <a href="{{ Ajuda::getUrl(['capitulo' => 'comecar']) }}">Começar e cuidar do sistema</a>. Para treinar a equipe, mostre o <a href="{{ Ajuda::getUrl(['capitulo' => 'equipe']) }}">Manual da equipe</a>: é o único capítulo que o colaborador vê.</p>
                    @else
                        <p>Comece pelo <a href="{{ Ajuda::getUrl(['capitulo' => 'equipe']) }}">Manual da equipe</a>.</p>
                    @endif
                    <p>Em cada tela, o link <strong>Como usar</strong> (no alto, à direita) abre a parte do manual daquela tela.</p>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
