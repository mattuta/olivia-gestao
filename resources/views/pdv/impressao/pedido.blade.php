@php
    use App\Support\Formato;
@endphp

@extends('pdv.impressao.layout')

@section('titulo', 'Pedido nº '.$venda->numero)

@section('conteudo')
    <div class="centro enorme">{{ $venda->mesa ? 'MESA '.mb_strtoupper($venda->mesa) : 'BALCÃO' }}</div>
    <div class="centro sub">Pedido nº {{ $venda->numero }} · {{ now()->format('d/m H:i') }}</div>
    <hr>

    @foreach ($itens as $item)
        <div class="grande">{{ Formato::quantidade($item->quantidade) }}x {{ $item->nome() }}</div>
        {{-- combo: o que vai no combo, para quem prepara --}}
        @foreach ($item->composicao ?? [] as $linha)
            <div class="obs">{{ Formato::quantidade((string) $linha['quantidade']) }}x {{ $produtos[$linha['produto_id']] ?? 'produto' }}</div>
        @endforeach
        @if ($item->observacao)<div class="obs forte">» {{ $item->observacao }}</div>@endif
    @endforeach
@endsection
