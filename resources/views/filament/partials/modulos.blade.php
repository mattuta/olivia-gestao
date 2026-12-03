@php($atual = filament()->getCurrentPanel()?->getId())

<nav class="olv-modulos" aria-label="Módulo">
    @foreach ($modulos as $painel => $rotulo)
        <a href="{{ filament()->getPanel($painel)->getHomeUrl() ?? filament()->getPanel($painel)->getUrl() }}" @class(['ativo' => $painel === $atual]) @if ($painel === $atual) aria-current="page" @endif>{{ $rotulo }}</a>
    @endforeach
</nav>
