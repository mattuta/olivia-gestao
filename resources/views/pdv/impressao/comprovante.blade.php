@php
    use App\Domain\Vendas\StatusVenda;
    use App\Models\Configuracao;
    use App\Support\Formato;
    use Brick\Math\BigDecimal;

    $meioDinheiro = (int) Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID);
    $brutoDo = fn ($item) => BigDecimal::of((string) $item->preco_unitario)->multipliedBy((string) $item->quantidade)->toScale(2, Brick\Math\RoundingMode::HalfUp);
    $bruto = BigDecimal::sum(BigDecimal::zero(), ...$venda->itens->map($brutoDo)->all());
    $descontos = $bruto->minus((string) $venda->total);
@endphp

@extends('pdv.impressao.layout')

@section('titulo', 'Comprovante nº '.$venda->numero)

@section('conteudo')
    <div class="centro grande">COMPROVANTE Nº {{ $venda->numero }}</div>
    <div class="centro sub">{{ ($venda->pago_em ?? $venda->created_at)->format('d/m/Y H:i') }}{{ $venda->mesa ? ' · Mesa '.$venda->mesa : '' }}</div>
    @if ($venda->status === StatusVenda::Cancelada)
        <div class="centro grande">*** CANCELADA ***</div>
    @elseif ($venda->status === StatusVenda::Aberta)
        <div class="centro forte">CONTA EM ABERTO</div>
    @endif
    <hr>

    @foreach ($venda->itens as $item)
        <div class="linha"><span>{{ Formato::quantidade($item->quantidade) }}x {{ $item->nome() }}</span><span>{{ Formato::moeda($brutoDo($item)) }}</span></div>
        @if ($item->observacao)<div class="obs">{{ $item->observacao }}</div>@endif
        @if (BigDecimal::of((string) $item->valor)->isZero())<div class="obs">cortesia</div>@endif
    @endforeach
    <hr>

    @if (! $descontos->isZero())
        <div class="linha"><span>Subtotal</span><span>{{ Formato::moeda($bruto) }}</span></div>
        <div class="linha"><span>Descontos</span><span>-{{ Formato::moeda($descontos) }}</span></div>
    @endif
    <div class="linha enorme"><span>TOTAL</span><span>{{ Formato::moeda($venda->total) }}</span></div>

    @if ($venda->pagamentos->isNotEmpty())
        <hr>
        @foreach ($venda->pagamentos as $pagamento)
            @php($troco = $pagamento->valor_recebido === null ? BigDecimal::zero() : BigDecimal::of((string) $pagamento->valor_recebido)->minus((string) $pagamento->valor))
            <div class="linha"><span>{{ $pagamento->meio->nome }}</span><span>{{ Formato::moeda($pagamento->valor) }}</span></div>
            @if ($pagamento->meio_pagamento_id === $meioDinheiro && $troco->isPositive())
                <div class="linha obs"><span>Recebido</span><span>{{ Formato::moeda($pagamento->valor_recebido) }}</span></div>
                <div class="linha obs forte"><span>Troco</span><span>{{ Formato::moeda($troco) }}</span></div>
            @endif
        @endforeach
    @endif

    <hr>
    <div class="centro">Obrigado pela visita!</div>
    @if ($venda->usuario)
        <div class="centro sub">Atendido por {{ $venda->usuario->name }}</div>
    @endif
@endsection
