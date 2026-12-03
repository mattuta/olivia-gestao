@php
    use App\Filament\Pdv\Pages\ContaMesaPdv;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.pdv.estilos')
    <style>
        .olv-conta-secao { margin-top: 14px; padding-top: 10px; border-top: var(--olv-borda); }
        .olv-conta-secao > strong { display: block; font-size: 15px; margin-bottom: 4px; }
        .olv-conta-item { display: flex; align-items: center; gap: 8px; padding: 6px 0; border-bottom: 1px dashed rgba(21, 42, 82, .3); }
        .olv-conta-item .nome { flex: 1; }
        .olv-conta-item .nome small { display: block; opacity: .75; }
        .olv-conta-item.pago { opacity: .55; }
        .olv-conta-item.escolhido { background: var(--olv-creme); }
        .olv-conta-item input[type=checkbox] { width: 20px; height: 20px; }
        .olv-pago-selo { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 1px 5px; }
        .olv-pessoas { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
    </style>

    @if ($contaMesa)
        <div class="olv-pdv" @include('filament.pdv.fila')>
            @include('filament.pdv.catalogo')

            <div class="olv-pdv-carrinho" id="pedido">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <strong style="font-size: 18px;">Mesa {{ $contaMesa->mesa }}</strong>
                    <span class="olv-nota">aberta {{ $tempo }}</span>
                </div>

                {{-- Pedido novo, ainda não lançado --}}
                @if ($carrinho === [])
                    <p class="olv-nota" style="margin-top: 8px;">Toque nos produtos para lançar na mesa.</p>
                @else
                    <div class="olv-conta-secao" style="border-top: 0; margin-top: 4px;">
                        <strong>Novo pedido</strong>
                        @include('filament.pdv.pedido')
                        @if ($erro)
                            <div class="olv-pdv-aviso">{{ $erro }}</div>
                        @endif
                        <button type="button" class="olv-pdv-receber" style="background: var(--olv-azul); color: var(--olv-branco);"
                            x-on:click="enfileirar(() => $wire.lancar())" x-bind:disabled="ocupado || {{ $resultado ? 'false' : 'true' }}" @disabled(! $resultado)>
                            Lançar na mesa {{ $resultado ? Formato::moeda($resultado->total) : '' }}
                        </button>
                    </div>
                @endif

                {{-- O que já está na conta --}}
                <div class="olv-conta-secao">
                    <strong>Na mesa</strong>
                    @forelse ($contaMesa->itens as $item)
                        @php($pago = $item->pago_em !== null)
                        @php($escolhido = in_array($item->id, $selecionados, true))
                        <div wire:key="item-{{ $item->id }}" @class(['olv-conta-item', 'pago' => $pago, 'escolhido' => $escolhido])>
                            @if ($modo === ContaMesaPdv::ITENS && ! $pago)
                                <input type="checkbox" aria-label="Pagar {{ $item->nome() }}" @checked($escolhido) wire:click="alternarItem({{ $item->id }})">
                            @endif
                            <div class="nome">
                                {{ Formato::quantidade($item->quantidade) }}× {{ $item->nome() }}
                                @if ($item->observacao)<small>{{ $item->observacao }}</small>@endif
                            </div>
                            @if ($pago)
                                <span class="olv-pago-selo">Pago</span>
                            @endif
                            <span class="olv-pdv-valor">{{ Formato::moeda($item->valor) }}</span>
                            @if (! $pago && $modo !== ContaMesaPdv::ITENS)
                                <button type="button" class="olv-pdv-mini" wire:click="removerItem({{ $item->id }})" wire:confirm="Tirar {{ $item->nome() }} da mesa?" aria-label="Tirar {{ $item->nome() }}">✕</button>
                            @endif
                        </div>
                    @empty
                        <p class="olv-nota">Nada lançado ainda.</p>
                    @endforelse

                    <div class="olv-pdv-totais">
                        @if ($contaMesa->desconto > 0)
                            <div><span>Subtotal</span><span>{{ Formato::moeda($contaMesa->subtotal) }}</span></div>
                            <div><span>Desconto</span><span>− {{ Formato::moeda($contaMesa->desconto) }}</span></div>
                        @endif
                        <div class="olv-pdv-total"><span>Total</span><span>{{ Formato::moeda($contaMesa->total) }}</span></div>
                        @if ($resumo['pago']->isPositive())
                            <div><span>Já pago</span><span>{{ Formato::moeda($resumo['pago']) }}</span></div>
                            <div style="font-weight: 800;"><span>Falta</span><span>{{ Formato::moeda($resumo['restante']) }}</span></div>
                        @endif
                    </div>

                    @if ($contaMesa->itens->isNotEmpty() && $contaMesa->pagamentos->isEmpty())
                        <div class="olv-pdv-pagamento" style="grid-template-columns: 1fr auto auto;">
                            <div>
                                <label for="desconto-conta">Desconto na conta</label>
                                <input id="desconto-conta" type="number" inputmode="decimal" step="0.01" min="0" wire:model="descontoConta">
                            </div>
                            <div class="olv-pdv-meios" style="margin: 0;">
                                <button type="button" class="olv-pdv-chip" wire:click="$set('tipoDescontoConta', 'valor')" aria-pressed="{{ $tipoDescontoConta === 'valor' ? 'true' : 'false' }}">R$</button>
                                <button type="button" class="olv-pdv-chip" wire:click="$set('tipoDescontoConta', 'percentual')" aria-pressed="{{ $tipoDescontoConta === 'percentual' ? 'true' : 'false' }}">%</button>
                            </div>
                            <button type="button" class="olv-pdv-mini" wire:click="aplicarDesconto">Aplicar</button>
                        </div>
                    @endif
                </div>

                {{-- Receber --}}
                @if ($resumo['restante']->isPositive())
                    <div class="olv-conta-secao">
                        <strong>Receber</strong>
                        <div class="olv-pdv-meios" style="margin-top: 0;">
                            <button type="button" class="olv-pdv-chip" wire:click="escolherModo('{{ ContaMesaPdv::TUDO }}')" aria-pressed="{{ $modo === ContaMesaPdv::TUDO ? 'true' : 'false' }}">Tudo</button>
                            <button type="button" class="olv-pdv-chip" wire:click="escolherModo('{{ ContaMesaPdv::IGUAIS }}')" aria-pressed="{{ $modo === ContaMesaPdv::IGUAIS ? 'true' : 'false' }}">Partes iguais</button>
                            <button type="button" class="olv-pdv-chip" wire:click="escolherModo('{{ ContaMesaPdv::ITENS }}')" aria-pressed="{{ $modo === ContaMesaPdv::ITENS ? 'true' : 'false' }}">Por itens</button>
                        </div>

                        @if ($modo === ContaMesaPdv::IGUAIS)
                            <div class="olv-pessoas olv-pdv-qtd">
                                <span style="min-width: auto;">Dividir o que falta por</span>
                                <button type="button" wire:click="alterarPessoas(-1)" aria-label="Menos pessoas">−</button>
                                <span>{{ $pessoas }}</span>
                                <button type="button" wire:click="alterarPessoas(1)" aria-label="Mais pessoas">+</button>
                            </div>
                            <p class="olv-nota" style="margin-top: 6px;">Partes: {{ collect($partes)->map(fn ($valor) => Formato::moeda($valor))->join(' · ') }}</p>
                        @elseif ($modo === ContaMesaPdv::ITENS)
                            <p class="olv-nota" style="margin-top: 6px;">Marque na lista acima os itens desta pessoa.</p>
                        @endif

                        @if ($parte)
                            <div class="olv-pdv-totais"><div style="font-weight: 800; font-size: 17px;"><span>Esta parte</span><span>{{ Formato::moeda($parte) }}</span></div></div>
                            @include('filament.pdv.recebimento')

                            @php($podeReceber = $pagamentos !== [] && $falta->isZero())
                            <button type="button" class="olv-pdv-receber" x-on:click="enfileirar(() => $wire.receber())" x-bind:disabled="ocupado || {{ $podeReceber ? 'false' : 'true' }}" @disabled(! $podeReceber)>
                                Receber {{ Formato::moeda($parte) }}
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if ($carrinho !== [])
            <a href="#pedido" class="olv-pdv-atalho">
                <span>Novo pedido · {{ $resultado ? Formato::moeda($resultado->total) : '—' }}</span>
                <span>Lançar ↓</span>
            </a>
        @endif
    @endif
</x-filament-panels::page>
