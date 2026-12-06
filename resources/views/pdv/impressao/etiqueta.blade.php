@php
    use App\Support\Formato;
@endphp

@extends('pdv.impressao.layout')

@section('titulo', 'Etiqueta '.$lote->nome)

{{-- etiqueta não é comprovante: sem o "não é documento fiscal" --}}
@section('sem-rodape', '1')

@section('conteudo')
    <div class="centro enorme">{{ mb_strtoupper($lote->nome) }}</div>
    @if ($lote->observacao)
        <div class="centro">{{ $lote->observacao }}</div>
    @endif
    <hr>
    <div class="linha"><span>Feito em</span><span class="forte">{{ $lote->feito_em->format('d/m/Y') }}</span></div>
    <div class="linha grande"><span>VALIDADE</span><span>{{ $lote->validade->format('d/m/Y') }}</span></div>
    @if ($lote->quantidade !== null)
        <div class="linha"><span>Quantidade</span><span>{{ Formato::quantidade($lote->quantidade) }} {{ $lote->unidade }}</span></div>
    @endif
    @if ($lote->usuario)
        <div class="linha"><span>Responsável</span><span>{{ $lote->usuario->name }}</span></div>
    @endif
@endsection
