{{-- Fila de toques: o Livewire junta/interrompe chamadas feitas enquanto outra está pendente;
     aqui cada toque espera o anterior responder, para nenhum se perder no balcão. Use: <div @include('filament.pdv.fila')> --}}
x-data="{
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
}"
