@php
    use App\Filament\Pdv\Pages\CaixaPdv;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.pdv.estilos')

    @if ($avisosValidade)
        <div class="olv-pdv-validade" role="status">
            <x-filament::icon icon="heroicon-o-calendar-days" style="width: 18px; height: 18px; flex: none;" />
            <span><strong>Validade:</strong> {{ implode(' · ', $avisosValidade) }}.</span>
            <a href="{{ \App\Filament\Pages\Validades::getUrl(panel: 'admin') }}">Ver validades</a>
        </div>
    @endif

    @if ($caixa === null)
        <x-filament::section>
            O caixa está fechado. Abra o caixa para começar a vender.
            <x-filament::button tag="a" :href="CaixaPdv::getUrl(panel: 'pdv')" style="margin-left: 8px;">Ir para o caixa</x-filament::button>
        </x-filament::section>
    @else
        <div class="olv-pdv" @include('filament.pdv.fila')>
            @include('filament.pdv.catalogo')

            {{-- Pedido e pagamento --}}
            <div class="olv-pdv-carrinho" id="pedido">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <strong style="font-size: 18px;">Pedido</strong>
                    @if ($carrinho !== [])
                        <button type="button" class="olv-pdv-mini" wire:click="limpar" wire:confirm="Limpar o pedido?">Limpar</button>
                    @endif
                </div>

                @if ($carrinho === [])
                    <p class="olv-nota" style="margin-top: 8px;">Toque nos produtos para montar o pedido.</p>
                @endif

                @include('filament.pdv.pedido')

                @if ($carrinho !== [])
                    <div class="olv-pdv-pagamento" style="grid-template-columns: 1fr auto;">
                        <div>
                            <label for="desconto-venda">Desconto na venda</label>
                            <input id="desconto-venda" type="number" inputmode="decimal" step="0.01" min="0" wire:model.blur="descontoVenda">
                        </div>
                        <div class="olv-pdv-meios" style="margin: 0;">
                            <button type="button" class="olv-pdv-chip" wire:click="$set('tipoDescontoVenda', 'valor')" aria-pressed="{{ $tipoDescontoVenda === 'valor' ? 'true' : 'false' }}">R$</button>
                            <button type="button" class="olv-pdv-chip" wire:click="$set('tipoDescontoVenda', 'percentual')" aria-pressed="{{ $tipoDescontoVenda === 'percentual' ? 'true' : 'false' }}">%</button>
                        </div>
                    </div>

                    <div class="olv-pdv-totais">
                        @if ($resultado && $resultado->descontoTotal()->isPositive())
                            <div><span>Subtotal</span><span>{{ Formato::moeda($resultado->bruto) }}</span></div>
                            <div><span>Descontos</span><span>− {{ Formato::moeda($resultado->descontoTotal()) }}</span></div>
                        @endif
                        <div class="olv-pdv-total"><span>Total</span><span>{{ $resultado ? Formato::moeda($resultado->total) : '—' }}</span></div>
                    </div>

                    @if ($erro)
                        <div class="olv-pdv-aviso">{{ $erro }}</div>
                    @elseif ($acimaDoLimite)
                        <div class="olv-pdv-aviso">Desconto acima de {{ Formato::percentual($limite) }}: só o dono pode dar.</div>
                    @endif

                    @if ($resultado && $resultado->total->isPositive())
                        @include('filament.pdv.recebimento')
                    @endif

                    @php($podeReceber = $resultado && ! $erro && ! $acimaDoLimite && ($resultado->total->isZero() || ($pagamentos !== [] && $falta->isZero())))
                    <button type="button" class="olv-pdv-receber" x-on:click="enfileirar(() => $wire.receber())" x-bind:disabled="ocupado || {{ $podeReceber ? 'false' : 'true' }}" @disabled(! $podeReceber)>
                        @if ($resultado && $resultado->total->isZero())
                            Registrar cortesia
                        @else
                            Receber {{ $resultado ? Formato::moeda($resultado->total) : '' }}
                        @endif
                    </button>
                @endif
            </div>
        </div>

        {{-- Celular: o pedido fica abaixo da grade; a barra leva até ele --}}
        @if ($carrinho !== [])
            <a href="#pedido" class="olv-pdv-atalho">
                <span>{{ Formato::quantidade($quantidadeItens) }} {{ $quantidadeItens->isEqualTo(1) ? 'item' : 'itens' }} · {{ $resultado ? Formato::moeda($resultado->total) : '—' }}</span>
                <span>Ver pedido ↓</span>
            </a>
        @endif
    @endif
</x-filament-panels::page>
