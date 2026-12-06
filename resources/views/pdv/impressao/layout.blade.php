<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') — Olívia</title>
    {{-- Impressora térmica de 58 mm. A altura da página é medida ao carregar (o Chrome não aceita "58mm auto");
         este valor só vale se o JavaScript não rodar. --}}
    <style id="olv-pagina">@page { size: 58mm 297mm; margin: 0; }</style>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        /* área útil de ~48 mm, igual na tela e no papel, para a medida da altura valer */
        #impresso { width: 48mm; margin: 0 auto; padding: 2mm 0 6mm; font: 11px/1.3 'Courier New', ui-monospace, monospace; }
        .centro { text-align: center; }
        .marca { font-size: 15px; font-weight: 700; letter-spacing: .15em; }
        .sub { font-size: 10px; }
        .grande { font-size: 14px; font-weight: 700; }
        .enorme { font-size: 18px; font-weight: 700; }
        hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        .linha { display: flex; justify-content: space-between; gap: 4px; }
        .linha > :first-child { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .linha > :last-child { white-space: nowrap; }
        .obs { padding-left: 3mm; font-size: 10px; }
        .forte { font-weight: 700; }
        .acoes { margin: 8px 0; display: flex; gap: 6px; justify-content: center; font: 13px system-ui, sans-serif; }
        .acoes button { font: inherit; padding: 6px 10px; }
        @media screen { #impresso { outline: 1px solid #ddd; outline-offset: 3mm; margin-top: 6mm; } }
        @media print { .acoes { display: none; } }
    </style>
</head>
<body>
    <div class="acoes">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Fechar</button>
    </div>

    <main id="impresso">
        <div class="centro">
            <div class="marca">OLÍVIA</div>
            <div class="sub">café ateliê</div>
        </div>
        <hr>

        @yield('conteudo')

        @sectionMissing('sem-rodape')
            <hr>
            <div class="centro sub">NÃO É DOCUMENTO FISCAL</div>
        @endif
    </main>

    <script>
        // página do tamanho exato do impresso: 58 mm × altura do conteúdo (uma página, sem papel em branco)
        function olvAjustarPagina() {
            const altura = Math.ceil(document.getElementById('impresso').getBoundingClientRect().height * 25.4 / 96) + 2;
            document.getElementById('olv-pagina').textContent = '@page { size: 58mm ' + altura + 'mm; margin: 0; }';
        }
        window.addEventListener('load', () => {
            olvAjustarPagina();
            @if ($auto)
                setTimeout(() => window.print(), 150);
            @endif
        });
        window.addEventListener('beforeprint', olvAjustarPagina);
    </script>
</body>
</html>
