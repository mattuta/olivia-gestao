@php
    use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')
    <style>
        .olv-maquininhas .melhor td { font-weight: 600; }
        .olv-maquininhas .economia { color: #15803d; }
        .olv-maquininhas .gasto { color: #dc2626; }
        .olv-maquininhas .detalhe { font-size: 12px; font-weight: 400; }
    </style>

    <x-filament::section heading="Quanto passa na maquininha por mês" :description="$origem">
        <div class="olv-filtros">
            @foreach ($modalidades as $modalidade)
                <div>
                    <label for="volume-{{ $modalidade->value }}">{{ $modalidade->rotulo() }}</label>
                    <x-filament::input.wrapper prefix="R$">
                        <x-filament::input id="volume-{{ $modalidade->value }}" type="text" inputmode="decimal"
                            wire:model.live.debounce.500ms="volumes.{{ $modalidade->value }}" />
                    </x-filament::input.wrapper>
                </div>
            @endforeach
            <div style="align-self: end;">
                <x-filament::button color="gray" wire:click="recarregar" icon="heroicon-o-arrow-path">Recalcular pelos fechamentos</x-filament::button>
            </div>
        </div>
        <p class="olv-nota" style="margin-top: 8px;">
            Dinheiro e Pix direto na chave ficam fora: não pagam taxa. A modalidade de cada meio está em
            <a href="{{ MeioPagamentoResource::getUrl() }}" style="text-decoration: underline;">Meios de pagamento</a>.
            Mude os valores para simular outro movimento; nada é gravado.
        </p>
    </x-filament::section>

    <x-filament::section heading="Comparação">
        @if ($erro)
            {{ $erro }}
        @elseif ($resultado === [])
            Nenhuma maquininha para comparar. <a href="{{ $cadastroUrl }}" style="text-decoration: underline;">Cadastre as taxas de cada empresa</a>.
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela olv-maquininhas">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Maquininha</th>
                            <th>Taxas no mês</th>
                            <th>Fixo no mês</th>
                            <th>Custo no mês</th>
                            <th>Taxa efetiva</th>
                            <th>Contra a atual</th>
                            <th>Quando vira</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($resultado as $i => $linha)
                            @php($maquininha = $maquininhas[$linha->maquininha->id])
                            <tr wire:key="maq-{{ $maquininha->id }}" @class(['melhor' => $i === 0])>
                                <td>{{ $i + 1 }}º</td>
                                <td>
                                    {{ $maquininha->rotulo() }}
                                    @if ($maquininha->atual)
                                        <x-filament::badge color="info" style="display: inline-flex;">atual</x-filament::badge>
                                    @endif
                                    <div class="olv-nota detalhe">
                                        {{ collect([$maquininha->prazo_recebimento ? 'recebe '.$maquininha->prazo_recebimento : null, $maquininha->consultado_em ? 'taxas de '.$maquininha->consultado_em->format('d/m/Y') : null])->filter()->join(' · ') }}
                                    </div>
                                </td>
                                <td title="{{ collect($modalidades)->map(fn ($m) => $m->rotulo().': '.Formato::percentual($maquininha->taxa($m), 2).' = '.Formato::moeda($linha->custoPorModalidade[$m->value]))->join(' · ') }}">
                                    {{ Formato::moeda($linha->custoTaxas) }}
                                </td>
                                <td>{{ $linha->custoFixo->isZero() ? '—' : Formato::moeda($linha->custoFixo) }}</td>
                                <td><b>{{ Formato::moeda($linha->custoMes) }}</b></td>
                                <td>{{ $linha->taxaEfetiva ? Formato::percentual($linha->taxaEfetiva, 2) : '—' }}</td>
                                <td>
                                    @if ($linha->diferencaAtual === null || $maquininha->atual)
                                        —
                                    @elseif ($linha->diferencaAtual->isNegative())
                                        <span class="economia">economiza {{ Formato::moeda($linha->diferencaAtual->abs()) }}/mês</span>
                                        <div class="detalhe economia">{{ Formato::moeda($linha->diferencaAtual->abs()->multipliedBy(12)) }}/ano</div>
                                    @elseif ($linha->diferencaAtual->isPositive())
                                        <span class="gasto">gasta {{ Formato::moeda($linha->diferencaAtual) }}/mês a mais</span>
                                    @else
                                        empata
                                    @endif
                                </td>
                                <td class="detalhe">
                                    @if ($i === 0)
                                        a mais barata com este movimento
                                    @elseif ($linha->virada)
                                        fica mais barata que a 1ª {{ $linha->compensaAcima ? 'acima' : 'abaixo' }} de {{ Formato::moeda($linha->virada) }}/mês
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <x-filament::button size="xs" color="gray" wire:click="aplicar({{ $maquininha->id }})"
                                        wire:confirm="Copiar as taxas de {{ $maquininha->rotulo() }} para os meios de pagamento (débito, crédito, Pix…) e marcar como a atual? A taxa média das metas muda junto.">
                                        Usar estas taxas
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="olv-nota" style="margin-top: 8px;">
                Custo no mês = taxas sobre o volume de cada modalidade + mensalidade + preço da máquina dividido pelos meses.
                "Quando vira" mantém a mesma divisão entre débito, crédito e Pix. Passe o mouse em "Taxas no mês" para ver por modalidade.
                Confira o prazo para receber: receber na hora costuma custar mais.
            </p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
