@php
    use App\Domain\Equipe\Cpf;
    use App\Domain\Equipe\TipoLancamento;
    use App\Support\Formato;
    $c = $pagamento->colaborador;
    $d = $pagamento->detalhes;
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo {{ $pagamento->rotuloCompetencia() }} — {{ $c->nome }}</title>
    <style>
        @page { size: A4; margin: 18mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #111; font: 14px/1.45 system-ui, -apple-system, 'Segoe UI', sans-serif; }
        main { max-width: 170mm; margin: 0 auto; padding: 8mm 0; }
        .cabecalho { display: flex; align-items: center; gap: 10px; height: 48px; padding-bottom: 10px; border-bottom: 2px solid #152a52; }
        .cabecalho img { height: 100%; width: auto; }
        h1 { font-size: 20px; margin: 18px 0 4px; letter-spacing: .04em; }
        .sub { color: #555; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 16px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #ddd; text-align: left; }
        th { font-size: 12px; color: #555; font-weight: 600; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .total td { font-weight: 700; font-size: 16px; border-bottom: 2px solid #111; }
        .declaracao { margin: 24px 0 48px; }
        .assinaturas { display: flex; gap: 24mm; margin-top: 18mm; }
        .assinaturas div { flex: 1; border-top: 1px solid #111; padding-top: 4px; text-align: center; font-size: 12px; }
        .acoes { margin: 8px auto; max-width: 170mm; display: flex; gap: 8px; }
        .acoes button { font: inherit; padding: 6px 12px; }
        @media print { .acoes { display: none; } main { padding: 0; } }
    </style>
</head>
<body>
    <div class="acoes">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Fechar</button>
    </div>

    <main>
        <div class="cabecalho">
            <img src="{{ asset('images/marca/janela.svg') }}" alt="">
            <img src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
        </div>

        <h1>RECIBO DE PAGAMENTO</h1>
        <p class="sub">Referente a {{ Formato::mes(\Carbon\CarbonImmutable::parse($pagamento->competencia.'-01')) }}</p>

        <p>
            <strong>{{ $c->nome }}</strong>
            @if ($c->cpf) · CPF {{ Cpf::formatado($c->cpf) }}@endif
            @if ($c->funcao) · {{ $c->funcao }}@endif
            <br>
            {{ $d['dias_trabalhados'] ?? 0 }} dia(s) trabalhado(s), {{ Formato::quantidade($d['horas_trabalhadas'] ?? '0') }} h
            @if (($d['faltas'] ?? 0) > 0)
                · {{ $d['faltas'] }} falta(s)
            @endif
        </p>

        <table>
            <thead><tr><th>Descrição</th><th class="num">Valor</th></tr></thead>
            <tbody>
                @foreach ($d['linhas'] ?? [] as $l)
                    <tr><td>{{ $l['descricao'] }} × {{ Formato::moeda($l['unitario']) }}</td><td class="num">{{ Formato::moeda($l['valor']) }}</td></tr>
                @endforeach
                @foreach ($d['lancamentos'] ?? [] as $l)
                    <tr>
                        <td>{{ $l['descricao'] }} ({{ \Carbon\CarbonImmutable::parse($l['data'])->format('d/m') }})</td>
                        <td class="num">{{ $l['tipo'] === TipoLancamento::Desconto->value ? '− ' : '+ ' }}{{ Formato::moeda($l['valor']) }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td>Total pago</td><td class="num">{{ Formato::moeda($pagamento->total) }}</td></tr>
            </tbody>
        </table>

        <p class="declaracao">
            Recebi de <strong>Olívia — Café e Ateliê</strong> a quantia de <strong>{{ Formato::moeda($pagamento->total) }}</strong>
            pelo trabalho de {{ Formato::mes(\Carbon\CarbonImmutable::parse($pagamento->competencia.'-01')) }},
            em {{ $pagamento->data_pagamento->format('d/m/Y') }}{{ $pagamento->meio ? ', por '.$pagamento->meio : '' }}.
        </p>

        <div class="assinaturas">
            <div>{{ $c->nome }}</div>
            <div>Olívia — Café e Ateliê</div>
        </div>
    </main>

    @if ($auto)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
