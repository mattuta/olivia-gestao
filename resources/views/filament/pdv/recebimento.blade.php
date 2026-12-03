{{-- Meios de pagamento, valores, falta e troco do que está sendo recebido --}}
@php
    use App\Support\Formato;
@endphp

<div class="olv-pdv-meios">
    @foreach ($meios as $meio)
        <button type="button" class="olv-pdv-meio" wire:key="meio-{{ $meio->id }}" wire:click="pagarCom({{ $meio->id }})"
            aria-pressed="{{ isset($pagamentos[$meio->id]) ? 'true' : 'false' }}">{{ $meio->nome }}</button>
    @endforeach
</div>

@foreach ($pagamentos as $meioId => $pagamento)
    @php($meio = $meios->firstWhere('id', $meioId))
    @continue($meio === null)
    <div class="olv-pdv-pagamento" wire:key="pag-{{ $meioId }}">
        <div>
            <label for="pag-{{ $meioId }}">{{ $meio->nome }}</label>
            <input id="pag-{{ $meioId }}" type="number" inputmode="decimal" step="0.01" min="0" wire:model.blur="pagamentos.{{ $meioId }}.valor">
        </div>
        <div>
            @if ($meioId === $meioDinheiro)
                <label for="rec-{{ $meioId }}">Recebido</label>
                <input id="rec-{{ $meioId }}" type="number" inputmode="decimal" step="0.01" min="0" placeholder="para o troco" wire:model.live.debounce.400ms="pagamentos.{{ $meioId }}.recebido">
            @endif
        </div>
        <button type="button" class="olv-pdv-mini" wire:click="tirarPagamento({{ $meioId }})" aria-label="Tirar {{ $meio->nome }}">✕</button>
    </div>
@endforeach

@if ($pagamentos !== [] && ! $falta->isZero())
    <div class="olv-pdv-aviso">{{ $falta->isPositive() ? 'Falta '.Formato::moeda($falta) : 'Passou '.Formato::moeda($falta->abs()).' do total' }}</div>
@endif

@if ($troco->isPositive())
    <div class="olv-pdv-troco"><span>Troco</span><span>{{ Formato::moeda($troco) }}</span></div>
@endif
