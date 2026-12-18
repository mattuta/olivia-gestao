@php
    use App\Filament\Pdv\Pages\CaixaPdv;
    use App\Models\CaixaMovimento;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    @foreach ($pendentes as $dataPendente)
        <x-filament::section heading="Fechamento de {{ \Carbon\CarbonImmutable::parse($dataPendente)->format('d/m/Y') }} a decidir" wire:key="pendente-{{ $dataPendente }}">
            Este dia já tinha fechamento lançado quando o caixa foi fechado. Confira a diferença e escolha: atualizar com as vendas do PDV ou manter o que foi lançado.
            <div style="display: flex; gap: 12px; margin-top: 12px; flex-wrap: wrap;">
                {{ ($this->atualizarFechamentoAction)(['data' => $dataPendente]) }}
                {{ ($this->manterFechamentoAction)(['data' => $dataPendente]) }}
            </div>
        </x-filament::section>
    @endforeach

    @if ($caixa === null)
        <x-filament::section>
            Nenhum caixa aberto. Use <strong>Abrir caixa</strong> com o dinheiro que está na gaveta (fundo de troco) para começar a vender.
        </x-filament::section>
    @else
        <x-filament::section
            heading="Caixa aberto"
            description="Desde {{ $caixa->aberto_em->format('d/m/Y H:i') }}{{ $caixa->abertoPor ? ' por '.$caixa->abertoPor->name : '' }}"
        >
            <div class="olv-cards">
                <div class="olv-card"><span>Vendas</span><strong>{{ $resumo['quantidade'] }}</strong></div>
                <div class="olv-card"><span>Total vendido</span><strong>{{ Formato::moeda($resumo['total']) }}</strong></div>
                <div class="olv-card"><span>Fundo de troco</span><strong>{{ Formato::moeda($conferencia->fundoTroco) }}</strong></div>
                <div class="olv-card"><span>Dinheiro das vendas</span><strong>{{ Formato::moeda($conferencia->recebidoDinheiro) }}</strong></div>
                <div class="olv-card"><span>Suprimentos</span><strong>{{ Formato::moeda($conferencia->suprimentos) }}</strong></div>
                <div class="olv-card"><span>Sangrias</span><strong>{{ Formato::moeda($conferencia->sangrias) }}</strong></div>
                <div class="olv-card"><span>Esperado na gaveta</span><strong>{{ Formato::moeda($conferencia->esperado) }}</strong></div>
            </div>

            @if ($resumo['porMeio'] !== [])
                <p class="olv-nota" style="margin-top: 12px;">
                    Por meio:
                    @foreach ($resumo['porMeio'] as $meio => $valor)
                        {{ $meio }} {{ Formato::moeda($valor) }}@if (! $loop->last) · @endif
                    @endforeach
                </p>
            @endif
        </x-filament::section>

        @if ($vendas->isNotEmpty())
            <x-filament::section heading="Vendas deste caixa" collapsible>
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead>
                            <tr><th>Nº</th><th>Mesa</th><th>Hora</th><th>Itens</th><th class="num">Total</th><th>Pagamento</th><th>Quem</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($vendas as $venda)
                                @php($cancelada = $venda->status === App\Domain\Vendas\StatusVenda::Cancelada)
                                <tr wire:key="venda-{{ $venda->id }}" @style(['opacity: .55; text-decoration: line-through' => $cancelada])>
                                    <td>{{ $venda->numero }}</td>
                                    <td>{{ $venda->mesa ?? "—" }}{{ $venda->status === App\Domain\Vendas\StatusVenda::Aberta ? " (aberta)" : "" }}</td>
                                    <td>{{ $venda->created_at->format('H:i') }}</td>
                                    <td>{{ $venda->itens->map(fn ($item) => Formato::quantidade($item->quantidade).'× '.$item->nome())->join(', ') }}</td>
                                    <td class="num">{{ Formato::moeda($venda->total) }}</td>
                                    <td>{{ $venda->pagamentos->map(fn ($pagamento) => $pagamento->meio->nome)->join(' + ') ?: 'cortesia' }}</td>
                                    <td>{{ $venda->usuario?->name ?? '—' }}</td>
                                    <td style="text-decoration: none;">
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <a href="{{ route('pdv.imprimir.comprovante', ['venda' => $venda, 'auto' => 1]) }}" target="_blank" class="olv-nota" style="text-decoration: underline;">Imprimir</a>
                                            @if ($cancelada)
                                                <span class="olv-nota" title="{{ $venda->motivo_cancelamento }}">Cancelada</span>
                                            @else
                                                {{ ($this->cancelarAction)(['venda' => $venda->id]) }}
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        @if ($movimentos->isNotEmpty())
            <x-filament::section heading="Sangrias e suprimentos">
                <div class="olv-rolagem">
                    <table class="olv-tabela">
                        <thead>
                            <tr><th>Hora</th><th>Tipo</th><th class="num">Valor</th><th>Motivo</th><th>Quem</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($movimentos as $movimento)
                                <tr>
                                    <td>{{ $movimento->created_at->format('H:i') }}</td>
                                    <td>{{ CaixaMovimento::TIPOS[$movimento->tipo] }}</td>
                                    <td class="num">{{ ($movimento->tipo === CaixaMovimento::SANGRIA ? '− ' : '+ ').Formato::moeda($movimento->valor) }}</td>
                                    <td>{{ $movimento->motivo ?? '—' }}</td>
                                    <td>{{ $movimento->usuario?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    @endif

    @if ($anteriores->isNotEmpty())
        <x-filament::section heading="Caixas anteriores" collapsible>
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Aberto</th><th>Fechado</th><th class="num">Esperado</th><th class="num">Contado</th><th>Diferença</th><th>Quem fechou</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($anteriores as $anterior)
                            @php($c = $anterior->conferencia())
                            <tr>
                                <td>{{ $anterior->aberto_em->format('d/m/Y H:i') }}</td>
                                <td>{{ $anterior->fechado_em->format('d/m/Y H:i') }}</td>
                                <td class="num">{{ Formato::moeda($c->esperado) }}</td>
                                <td class="num">{{ Formato::moeda($c->contado) }}</td>
                                <td @class(['olv-acima' => $c->diferenca->isNegative(), 'olv-ok' => $c->diferenca->isZero()])>{{ CaixaPdv::textoDiferenca($c->diferenca) }}</td>
                                <td>{{ $anterior->fechadoPor?->name ?? '—' }}</td>
                                <td>{{ ($this->corrigirContagemAction)(['caixa' => $anterior->id]) }}</td>
                            </tr>
                            @if (str_contains((string) $anterior->observacoes, 'Contagem corrigida'))
                                <tr><td colspan="7" class="olv-nota" style="white-space: pre-line;">{{ $anterior->observacoes }}</td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
