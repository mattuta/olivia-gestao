@php
    use App\Filament\Pdv\Pages\CaixaPdv;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    <style>
        .olv-pdv { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 400px); gap: 16px; align-items: start; }
        @media (max-width: 900px) { .olv-pdv { grid-template-columns: minmax(0, 1fr); } }
        .olv-pdv-filtros { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .olv-pdv-chip { border: var(--olv-borda); border-radius: 999px; padding: 6px 14px; background: var(--olv-branco); font-weight: 600; font-size: 14px; }
        .olv-pdv-chip[aria-pressed="true"] { background: var(--olv-amarelo); box-shadow: var(--olv-sombra-p); }
        .olv-pdv-busca { flex: 1 1 180px; border: var(--olv-borda); border-radius: var(--olv-raio); padding: 6px 10px; background: var(--olv-branco); }
        .olv-pdv-grade { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
        .olv-pdv-produto { border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); box-shadow: var(--olv-sombra-p); padding: 12px 10px; min-height: 84px; text-align: left; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; }
        .olv-pdv-produto:active { transform: translate(2px, 2px); box-shadow: none; }
        .olv-pdv-produto strong { font-size: 15px; line-height: 1.2; }
        .olv-pdv-produto span { font-variant-numeric: tabular-nums; color: var(--olv-marinho); font-weight: 700; }
        .olv-pdv-produto.combo { background: var(--olv-creme); }
        .olv-pdv-carrinho { border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); box-shadow: var(--olv-sombra); padding: 12px; position: sticky; top: 72px; }
        .olv-pdv-linha { border-bottom: 1px dashed rgba(21, 42, 82, .3); padding: 8px 0; }
        .olv-pdv-linha-topo { display: flex; align-items: center; gap: 8px; }
        .olv-pdv-linha-nome { flex: 1; font-weight: 600; cursor: pointer; }
        .olv-pdv-linha-nome small { display: block; font-weight: 400; opacity: .75; }
        .olv-pdv-qtd { display: flex; align-items: center; gap: 4px; }
        .olv-pdv-qtd button { width: 32px; height: 32px; border: var(--olv-borda); border-radius: var(--olv-raio); font-weight: 700; background: var(--olv-papel); }
        .olv-pdv-qtd span { min-width: 28px; text-align: center; font-variant-numeric: tabular-nums; }
        .olv-pdv-valor { min-width: 76px; text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; }
        .olv-pdv-detalhe { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-top: 8px; }
        .olv-pdv-detalhe input { width: 100%; border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 4px 6px; }
        .olv-pdv-detalhe label { font-size: 12px; }
        .olv-pdv-mini { border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 4px 8px; font-size: 13px; background: var(--olv-papel); }
        .olv-pdv-totais { margin-top: 10px; font-variant-numeric: tabular-nums; }
        .olv-pdv-totais div { display: flex; justify-content: space-between; padding: 2px 0; }
        .olv-pdv-total { font-size: 24px; font-weight: 800; border-top: var(--olv-borda); margin-top: 6px; padding-top: 6px !important; }
        .olv-pdv-meios { display: flex; flex-wrap: wrap; gap: 6px; margin: 10px 0 6px; }
        .olv-pdv-meio { border: var(--olv-borda); border-radius: var(--olv-raio); padding: 8px 12px; font-weight: 700; background: var(--olv-papel); }
        .olv-pdv-meio[aria-pressed="true"] { background: var(--olv-azul); color: var(--olv-branco); }
        .olv-pdv-pagamento { display: grid; grid-template-columns: 1fr 1fr auto; gap: 6px; align-items: end; margin-top: 6px; }
        .olv-pdv-pagamento input { width: 100%; border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 6px; font-variant-numeric: tabular-nums; }
        .olv-pdv-pagamento label { font-size: 12px; display: block; }
        .olv-pdv-receber { width: 100%; margin-top: 12px; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-amarelo); box-shadow: var(--olv-sombra); font-size: 18px; font-weight: 800; padding: 12px; }
        .olv-pdv-receber:disabled { opacity: .45; box-shadow: none; cursor: not-allowed; }
        .olv-pdv-aviso { margin-top: 8px; color: #b91c1c; font-size: 13px; font-weight: 600; }
        .olv-pdv-atalho { display: none; }
        @media (max-width: 900px) {
            .olv-pdv-atalho { display: flex; position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 20; justify-content: space-between; align-items: center; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-amarelo); box-shadow: var(--olv-sombra); padding: 10px 14px; font-weight: 800; color: var(--olv-tinta); }
            .olv-pdv { padding-bottom: 72px; }
        }
        .olv-pdv-troco { margin-top: 8px; background: var(--olv-amarelo); border: var(--olv-borda); border-radius: var(--olv-raio); padding: 6px 10px; font-size: 18px; font-weight: 800; display: flex; justify-content: space-between; }
    </style>

    @if ($caixa === null)
        <x-filament::section>
            O caixa está fechado. Abra o caixa para começar a vender.
            <x-filament::button tag="a" :href="CaixaPdv::getUrl(panel: 'pdv')" style="margin-left: 8px;">Ir para o caixa</x-filament::button>
        </x-filament::section>
    @else
        {{-- Fila de toques: o Livewire junta/interrompe chamadas feitas enquanto outra está pendente;
             aqui cada toque espera o anterior responder, para nenhum se perder no balcão. --}}
        <div class="olv-pdv" x-data="{
            fila: [],
            ocupado: false,
            enfileirar(chamada) { this.fila.push(chamada); this.processar() },
            async processar() {
                if (this.ocupado) return
                this.ocupado = true
                while (this.fila.length) {
                    try { await this.fila.shift()() } catch (erro) { console.error(erro) }
                }
                this.ocupado = false
            },
        }">
            {{-- Produtos --}}
            <div>
                <div class="olv-pdv-filtros">
                    <input type="search" class="olv-pdv-busca" placeholder="Buscar produto…" wire:model.live.debounce.300ms="busca" aria-label="Buscar produto">
                    <button type="button" class="olv-pdv-chip" wire:click="$set('categoria', null)" aria-pressed="{{ $categoria === null ? 'true' : 'false' }}">Tudo</button>
                    @foreach ($catalogo['categorias'] as $nomeCategoria)
                        <button type="button" class="olv-pdv-chip" wire:click="$set('categoria', @js($nomeCategoria))" aria-pressed="{{ $categoria === $nomeCategoria ? 'true' : 'false' }}">{{ $nomeCategoria }}</button>
                    @endforeach
                </div>

                @if ($catalogo['itens'] === [])
                    <p class="olv-nota">Nenhum produto ativo com preço{{ $busca !== '' ? ' com esse nome' : '' }}.</p>
                @endif

                <div class="olv-pdv-grade">
                    @foreach ($catalogo['itens'] as $item)
                        <button type="button" wire:key="cat-{{ $item['tipo'] }}-{{ $item['id'] }}" @class(['olv-pdv-produto', 'combo' => $item['tipo'] === 'combo'])
                            x-on:click="enfileirar(() => $wire.adicionar('{{ $item['tipo'] }}', {{ $item['id'] }}))">
                            <strong>{{ $item['nome'] }}</strong>
                            <span>{{ Formato::moeda($item['preco']) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Carrinho e pagamento --}}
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

                @foreach ($carrinho as $indice => $item)
                    @php($linha = $resultado?->linhas[$indice] ?? null)
                    <div class="olv-pdv-linha" wire:key="linha-{{ $indice }}">
                        <div class="olv-pdv-linha-topo">
                            <div class="olv-pdv-linha-nome" wire:click="abrirLinha({{ $indice }})" title="Observação e desconto">
                                {{ $catalogo['nomes'][$item['tipo'].':'.$item['id']] ?? 'Item indisponível' }}
                                @if ($item['observacao'] !== '')<small>{{ $item['observacao'] }}</small>@endif
                                @if ($linha && $linha->liquido->isZero())<small>Cortesia</small>
                                @elseif ($linha && $linha->liquido->isLessThan($linha->bruto))<small>Desconto {{ Formato::moeda($linha->bruto->minus($linha->liquido)) }}</small>@endif
                            </div>
                            <div class="olv-pdv-qtd">
                                <button type="button" x-on:click="enfileirar(() => $wire.alterarQuantidade({{ $indice }}, -1))" aria-label="Menos">−</button>
                                <span>{{ Formato::quantidade($item['quantidade']) }}</span>
                                <button type="button" x-on:click="enfileirar(() => $wire.alterarQuantidade({{ $indice }}, 1))" aria-label="Mais">+</button>
                            </div>
                            <div class="olv-pdv-valor">{{ $linha ? Formato::moeda($linha->liquido) : '—' }}</div>
                        </div>

                        @if ($linhaAberta === $indice)
                            <div class="olv-pdv-detalhe">
                                <div style="grid-column: 1 / -1;">
                                    <label for="obs-{{ $indice }}">Observação</label>
                                    <input id="obs-{{ $indice }}" type="text" maxlength="255" placeholder="ex.: sem açúcar" wire:model.blur="carrinho.{{ $indice }}.observacao">
                                </div>
                                <div>
                                    <label for="desc-{{ $indice }}">Desconto (R$)</label>
                                    <input id="desc-{{ $indice }}" type="number" inputmode="decimal" step="0.01" min="0" wire:model.blur="carrinho.{{ $indice }}.desconto">
                                </div>
                                <div style="display: flex; gap: 6px; align-items: end;">
                                    <button type="button" class="olv-pdv-mini" wire:click="cortesia({{ $indice }})">{{ $linha && $linha->liquido->isZero() ? 'Tirar cortesia' : 'Cortesia' }}</button>
                                    <button type="button" class="olv-pdv-mini" wire:click="remover({{ $indice }})">Remover</button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach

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
