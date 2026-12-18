<?php

namespace App\Filament\Pdv\Concerns;

use App\Models\Venda;

/**
 * Ao lançar o pedido, abre a impressão das comandas (cozinha, barista) sozinha, numa moldura escondida:
 * não abre aba nova nem é barrada como pop-up. Sem nada para preparar, a página não imprime.
 */
trait ImprimeComandas
{
    /** @param  list<int>  $itens  só os itens deste lançamento (vazio = todos) */
    protected function imprimirComandas(Venda $venda, array $itens = []): void
    {
        $url = route('pdv.imprimir.pedido', array_filter(['venda' => $venda, 'itens' => implode(',', $itens), 'auto' => 1]));

        $this->js('(() => {
            document.querySelectorAll("iframe.olv-comandas").forEach((f) => f.remove());
            const f = document.createElement("iframe");
            f.className = "olv-comandas";
            f.setAttribute("aria-hidden", "true");
            f.style.cssText = "position: fixed; left: -10000px; top: 0; width: 400px; height: 600px; border: 0;";
            f.src = '.json_encode($url).';
            document.body.appendChild(f);
        })()');
    }
}
