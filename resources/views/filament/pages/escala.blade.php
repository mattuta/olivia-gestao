@php
    use App\Domain\Equipe\Presenca;
    use App\Filament\Pages\Escala;
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')
    <style>
        .olv-escala td, .olv-escala th { vertical-align: top; min-width: 92px; }
        .olv-escala .pessoa { min-width: 140px; }
        .olv-escala .hoje { background: rgba(60, 96, 169, .07); }
        .olv-turno { display: block; width: 100%; text-align: left; margin-bottom: 4px; padding: 3px 6px; border: 1px solid rgba(127, 127, 127, .3); border-radius: 6px; font-size: 13px; font-variant-numeric: tabular-nums; background: transparent; }
        button.olv-turno { cursor: pointer; }
        .olv-turno.trabalhou { border-color: #16a34a; }
        .olv-turno.faltou { border-color: #dc2626; text-decoration: line-through; opacity: .7; }
        .olv-turno small { display: block; font-size: 11px; opacity: .7; }
        .olv-mais { font-size: 13px; opacity: .6; cursor: pointer; background: none; border: 0; padding: 2px 4px; }
        .olv-mais:hover { opacity: 1; }
    </style>

    <x-filament::section>
        <div class="olv-filtros">
            <x-filament::button color="gray" icon="heroicon-o-chevron-left" wire:click="mudarSemana(-1)" aria-label="Semana anterior" />
            <div>
                <label for="semana">Semana de</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="semana" type="date" wire:model.live="semana" />
                </x-filament::input.wrapper>
            </div>
            <x-filament::button color="gray" icon="heroicon-o-chevron-right" wire:click="mudarSemana(1)" aria-label="Próxima semana" />
            <div class="olv-nota">{{ $inicio->format('d/m') }} a {{ $inicio->addDays(6)->format('d/m/Y') }}</div>
        </div>
    </x-filament::section>

    <x-filament::section>
        @if ($linhas->isEmpty())
            Nenhum colaborador ativo.
            @if ($dono)<a href="{{ \App\Filament\Resources\Colaboradores\ColaboradorResource::getUrl('index') }}" style="text-decoration: underline;">Cadastrar a equipe</a>@endif
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela olv-escala">
                    <thead>
                        <tr>
                            <th class="pessoa">Pessoa</th>
                            @foreach ($dias as $dia)
                                <th @class(['hoje' => $dia->isToday()])>{{ Escala::rotuloDia($dia) }}</th>
                            @endforeach
                            <th class="num">Horas</th>
                            @if ($dono)<th class="num">Custo previsto</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($linhas as $linha)
                            @php($c = $linha['colaborador'])
                            <tr>
                                <td class="pessoa">
                                    <strong>{{ $c->nomeCurto() }}</strong>
                                    @if ($c->funcao)<div class="olv-nota">{{ $c->funcao }}</div>@endif
                                </td>
                                @foreach ($dias as $dia)
                                    <td @class(['hoje' => $dia->isToday()])>
                                        @foreach ($linha['porDia'][$dia->toDateString()] ?? [] as $turno)
                                            @php($classe = $turno->presenca?->value ?? 'conferir')
                                            @if ($dono)
                                                <button type="button" class="olv-turno {{ $classe }}" wire:click="mountAction('editarTurno', { turno: {{ $turno->id }} })" title="{{ $turno->presenca?->rotulo() ?? 'A conferir' }}{{ $turno->observacao ? ' — '.$turno->observacao : '' }}">
                                            @else
                                                <span class="olv-turno {{ $classe }}" title="{{ $turno->observacao }}">
                                            @endif
                                                {{ $turno->horario() }}
                                                @if ($turno->presenca === Presenca::Trabalhou) ✓ @elseif ($turno->presenca === Presenca::Faltou) ✗ @endif
                                                @if ($turno->horas_reais !== null)<small>{{ Formato::quantidade($turno->horas_reais) }} h reais</small>@endif
                                                @if ($turno->observacao)<small>{{ $turno->observacao }}</small>@endif
                                            @if ($dono)</button>@else</span>@endif
                                        @endforeach
                                        @if ($dono && $c->ativo)
                                            <button type="button" class="olv-mais" wire:click="mountAction('novoTurno', { colaborador: {{ $c->id }}, data: '{{ $dia->toDateString() }}' })" aria-label="Novo turno">+ turno</button>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="num">{{ Formato::quantidade($linha['horas']) }} h</td>
                                @if ($dono)
                                    <td class="num">
                                        @if ($linha['custo']->isPositive())
                                            {{ Formato::moeda($linha['custo']) }}
                                        @else
                                            <span class="olv-nota">{{ $c->remuneracaoEm($inicio)?->forma === \App\Domain\Equipe\FormaRemuneracao::Mensal ? 'mensal' : '—' }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($dono)
                        <tfoot>
                            <tr>
                                <th colspan="{{ 8 }}"></th>
                                <th class="num">{{ Formato::quantidade($linhas->reduce(fn ($s, $l) => $s->plus($l['horas']), \Brick\Math\BigDecimal::zero())) }} h</th>
                                <th class="num">{{ Formato::moeda($linhas->reduce(fn ($s, $l) => $s->plus($l['custo']), \Brick\Math\BigDecimal::zero())) }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <p class="olv-nota" style="margin-top: 8px;">
                ✓ trabalhou · ✗ faltou · sem marca = a conferir.
                @if ($dono) Custo previsto: diárias e horas da semana (a falta não conta; mensal já está no mês). @endif
            </p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
