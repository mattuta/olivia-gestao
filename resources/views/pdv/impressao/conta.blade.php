@php
    use App\Support\Formato;
@endphp

@extends('pdv.impressao.layout')

@section('titulo', 'Conta da mesa '.$venda->mesa)

@section('conteudo')
    <div class="centro enorme">CONTA · MESA {{ mb_strtoupper((string) $venda->mesa) }}</div>
    <div class="centro sub">{{ now()->format('d/m/Y H:i') }}</div>
    <hr>

    @foreach ($venda->itens as $item)
        <div class="linha"><span>{{ Formato::quantidade($item->quantidade) }}x {{ $item->nome() }}</span><span>{{ Formato::moeda($item->valor) }}</span></div>
        @if ($item->pago_em)<div class="obs">pago</div>@endif
    @endforeach
    <hr>

    @if ((string) $venda->desconto !== '0.00')
        <div class="linha"><span>Subtotal</span><span>{{ Formato::moeda($venda->subtotal) }}</span></div>
        <div class="linha"><span>Desconto</span><span>-{{ Formato::moeda($venda->desconto) }}</span></div>
    @endif
    <div class="linha enorme"><span>TOTAL</span><span>{{ Formato::moeda($venda->total) }}</span></div>

    @if ($venda->pagamentos->isNotEmpty())
        <div class="linha"><span>Já pago</span><span>{{ Formato::moeda($venda->pago()) }}</span></div>
        <div class="linha grande"><span>FALTA</span><span>{{ Formato::moeda($restante) }}</span></div>
    @endif

    @if ($partes !== [])
        <hr>
        <div class="forte">Dividido por {{ count($partes) }}:</div>
        @foreach ($partes as $indice => $parte)
            <div class="linha"><span>Pessoa {{ $indice + 1 }}</span><span>{{ Formato::moeda($parte) }}</span></div>
        @endforeach
    @endif
@endsection
