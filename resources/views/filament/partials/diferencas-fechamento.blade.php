@include('filament.partials.estilos-tabela')

@if ($diferencas === [])
    <p>O fechamento já tem os mesmos valores do PDV.</p>
@else
    <div class="olv-rolagem">
        <table class="olv-tabela">
            <thead>
                <tr><th></th><th class="num">No fechamento</th><th class="num">No PDV</th></tr>
            </thead>
            <tbody>
                @foreach ($diferencas as $linha)
                    <tr>
                        <td>{{ $linha['campo'] }}</td>
                        <td class="num">{{ $linha['atual'] }}</td>
                        <td class="num"><strong>{{ $linha['pdv'] }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
