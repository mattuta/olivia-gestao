@php
    use App\Domain\Vendas\SetorPreparo;
    use App\Support\Formato;
@endphp

@extends('pdv.impressao.layout')

@section('titulo', 'Comandas do pedido nº '.$venda->numero)

{{-- nada para preparar (só itens prontos ou avulsos): não abre a impressão --}}
@if ($comandas === [])
    @section('sem-impressao', '1')
@endif

@section('folhas')
    @forelse ($comandas as $setor => $linhas)
        {{-- uma folha por setor: a impressora corta entre elas --}}
        <main class="folha">
            <div class="centro enorme">{{ mb_strtoupper(SetorPreparo::from($setor)->rotulo()) }}</div>
            <div class="centro grande">{{ $venda->mesa ? 'MESA '.mb_strtoupper($venda->mesa) : 'BALCÃO' }}</div>
            <div class="centro sub">Pedido nº {{ $venda->numero }} · {{ now()->format('d/m H:i') }}</div>
            <hr>

            @foreach ($linhas as $linha)
                <div class="grande">{{ Formato::quantidade($linha['quantidade']) }}x {{ $nomes[$linha['produto_id']] ?? 'produto' }}</div>
                @if ($linha['combo'])<div class="obs">combo {{ $linha['combo'] }}</div>@endif
                @if ($linha['observacao'])<div class="obs forte">» {{ $linha['observacao'] }}</div>@endif
            @endforeach
            <hr>
            <div class="centro sub">comanda de preparo</div>
        </main>
    @empty
        <main class="folha">
            <div class="centro grande">Pedido nº {{ $venda->numero }}</div>
            <hr>
            <div class="centro">Nada para a cozinha nem para o barista: os itens saem prontos.</div>
        </main>
    @endforelse
@endsection
