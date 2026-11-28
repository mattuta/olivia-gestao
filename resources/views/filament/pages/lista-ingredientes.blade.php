<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <p class="olv-nota">
        {{ $total }} {{ $total === 1 ? 'insumo usado' : 'insumos usados' }} {{ $produtos === 1 ? 'pela ficha ativa' : "pelas {$produtos} fichas ativas" }}, contando o que vai dentro das preparações.
        Ainda sem quantidades: para saber quanto de cada um sai por produto, veja as <x-filament::link :href="\App\Filament\Pages\Receitas::getUrl()">Receitas</x-filament::link>.
    </p>

    @foreach ($erros as $erro)
        <p class="olv-acima">Ficha não lida: {{ $erro }}</p>
    @endforeach

    @forelse ($grupos as $categoria => $linhas)
        <x-filament::section :heading="$categoria" :description="count($linhas).' '.(count($linhas) === 1 ? 'item' : 'itens')">
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Insumo</th><th>Embalagem de compra</th><th>Usado em</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($linhas as $linha)
                            <tr>
                                <td>
                                    {{ $linha['nome'] }}
                                    @if ($linha['marca'])
                                        <span class="olv-nota">· {{ $linha['marca'] }}</span>
                                    @endif
                                    @if ($linha['inativo'])
                                        <x-filament::badge color="gray" style="display: inline-flex;">inativo</x-filament::badge>
                                    @endif
                                </td>
                                <td>{{ $linha['embalagem'] ?? '—' }}</td>
                                <td>{{ implode(', ', $linha['produtos']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>
            Nenhuma ficha ativa usa insumos ainda. Cadastre os produtos em <strong>Produtos (fichas)</strong>.
        </x-filament::section>
    @endforelse
</x-filament-panels::page>
