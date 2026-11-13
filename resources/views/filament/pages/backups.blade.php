@php
    use App\Support\Formato;
@endphp

<x-filament-panels::page>
    @include('filament.partials.estilos-tabela')

    <x-filament::section>
        Um backup é feito todo dia ao meio-dia enquanto o sistema estiver ligado pelo <code>iniciar-olivia.bat</code>.
        Os últimos {{ $manter }} ficam em <code>{{ $diretorio }}</code>.
        <strong>Baixe um backup de vez em quando e guarde fora deste computador</strong> (pen drive, Google Drive):
        se o computador quebrar, é o que salva os dados.
    </x-filament::section>

    <x-filament::section heading="Backups no computador">
        @if ($backups === [])
            Nenhum backup ainda. Clique em "Fazer backup agora".
        @else
            <div class="olv-rolagem">
                <table class="olv-tabela">
                    <thead>
                        <tr><th>Data</th><th>Arquivo</th><th class="num">Tamanho</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $backup)
                            <tr>
                                <td>{{ $backup['data']->format('d/m/Y H:i') }}</td>
                                <td>{{ $backup['nome'] }}</td>
                                <td class="num">{{ Formato::numero(max(1, intdiv($backup['tamanho'], 1024)), 0) }} KB</td>
                                <td class="num">
                                    <x-filament::link tag="button" wire:click="baixar('{{ $backup['nome'] }}')" icon="heroicon-o-arrow-down-tray">Baixar</x-filament::link>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
