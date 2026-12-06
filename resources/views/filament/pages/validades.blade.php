@php
    use App\Filament\Resources\Compras\CompraResource;
    use App\Support\Formato;
    use Brick\Math\BigDecimal;
    use Brick\Math\RoundingMode;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section heading="Compras com validade" :description="'O que ainda resta de cada compra, pela data de validade. Avisa '.($diasAviso === 1 ? '1 dia' : $diasAviso.' dias').' antes de vencer.'">
        @if ($linhas === [])
            <p>Nenhuma compra com validade e saldo. Ao lançar uma compra, preencha a <strong>Validade</strong> do item para ele aparecer aqui.</p>
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Insumo</th><th>Validade</th><th class="num">Resta</th><th>Compra</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($linhas as ['lote' => $lote, 'item' => $item])
                            @php
                                $unidade = $item->insumo->unidade_base->value;
                                $conteudo = BigDecimal::of($item->conteudo_base_snapshot ?? '0');
                                $embalagens = $conteudo->isPositive() ? $lote->restante->dividedBy($conteudo, 1, RoundingMode::HalfUp) : null;
                            @endphp
                            <tr wire:key="validade-{{ $item->id }}">
                                <td>
                                    <strong>{{ $item->insumo->nome }}</strong>
                                    @if ($item->embalagem)
                                        <div class="olv-nota">{{ $item->embalagem->nome }}{{ $item->embalagem->marca ? ' · '.$item->embalagem->marca : '' }}</div>
                                    @endif
                                </td>
                                <td style="min-width: 150px;">
                                    {{ $item->validade->format('d/m/Y') }}
                                    <div style="display: flex; margin-top: 4px;"><x-filament::badge :color="$lote->situacao->cor()">{{ $lote->situacao->rotulo($lote->dias) }}</x-filament::badge></div>
                                </td>
                                <td class="num">
                                    {{ Formato::quantidade($lote->restante) }} {{ $unidade }}
                                    @if ($embalagens && $item->embalagem)
                                        <div class="olv-nota">≈ {{ Formato::numero($embalagens, 1) }} {{ $item->embalagem->nome }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if (auth()->user()->ehDono())
                                        <a href="{{ CompraResource::getUrl('edit', ['record' => $item->compra_id]) }}" style="text-decoration: underline;">nº {{ $item->compra_id }}</a>
                                    @else
                                        nº {{ $item->compra_id }}
                                    @endif
                                    <div class="olv-nota">{{ $item->compra->data->format('d/m/Y') }}</div>
                                </td>
                                <td style="white-space: nowrap; text-align: right;">
                                    {{ ($this->acabouAction)(['item' => $item->id]) }}
                                    {{ ($this->descartarAction)(['item' => $item->id]) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <p class="olv-nota" style="margin-top: 10px;">
            Quanto resta vem do saldo do estoque, considerando que o mais antigo sai primeiro. Se o saldo deste insumo não é acompanhado
            (sem fechamentos com vendas nem inventário), use <strong>Já acabou</strong> quando terminar.
        </p>
    </x-filament::section>

    <x-filament::section heading="Feito na casa" description="Lotes registrados em Registrar produção. Ficam na lista até você marcar Acabou ou Descartado.">
        @if ($feitos === [])
            <p>Nenhum lote em aberto. Ao fazer um bolo, uma massa ou uma calda, use <strong>Registrar produção</strong> (no alto) e imprima a etiqueta.</p>
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>O que foi feito</th><th>Validade</th><th class="num">Quantidade</th><th>Feito em</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($feitos as ['lote' => $lote, 'dias' => $dias, 'situacao' => $situacao])
                            <tr wire:key="feito-{{ $lote->id }}">
                                <td>
                                    <strong>{{ $lote->nome }}</strong>
                                    @if ($lote->observacao)
                                        <div class="olv-nota">{{ $lote->observacao }}</div>
                                    @endif
                                </td>
                                <td style="min-width: 150px;">
                                    {{ $lote->validade->format('d/m/Y') }}
                                    <div style="display: flex; margin-top: 4px;"><x-filament::badge :color="$situacao->cor()">{{ $situacao->rotulo($dias) }}</x-filament::badge></div>
                                </td>
                                <td class="num">{{ $lote->quantidade !== null ? Formato::quantidade($lote->quantidade).' '.$lote->unidade : '—' }}</td>
                                <td>
                                    {{ $lote->feito_em->format('d/m/Y') }}
                                    @if ($lote->usuario)
                                        <div class="olv-nota">{{ $lote->usuario->name }}</div>
                                    @endif
                                </td>
                                <td style="white-space: nowrap; text-align: right;">
                                    <x-filament::button tag="a" :href="route('etiqueta', ['lote' => $lote])" target="_blank" color="gray" size="sm" icon="heroicon-o-printer">Etiqueta</x-filament::button>
                                    {{ ($this->acabouLoteAction)(['lote' => $lote->id]) }}
                                    {{ ($this->descartadoLoteAction)(['lote' => $lote->id]) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
