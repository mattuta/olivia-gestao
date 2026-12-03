<div class="olv-marca">
    <img class="olv-marca-janela" src="{{ asset('images/marca/janela.svg') }}" alt="">
    <img src="{{ asset('images/marca/logo.svg') }}" alt="Olívia café ateliê">
    {{-- Com o PDV ligado, o seletor Gestão | PDV ao lado faz o papel do selo --}}
    @unless ($comSeletor ?? false)
        <span class="olv-marca-sistema">{{ $modulo ?? 'Gestão' }}</span>
    @endunless
</div>
