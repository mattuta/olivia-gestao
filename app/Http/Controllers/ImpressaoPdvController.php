<?php

namespace App\Http\Controllers;

use App\Domain\Vendas\Comandas;
use App\Domain\Vendas\DivisaoConta;
use App\Domain\Vendas\StatusVenda;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Models\Venda;
use App\Models\VendaItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Impressos do PDV para impressora térmica de 58 mm, pelo navegador (seção 15.9). Não são documento fiscal.
 * Comprovante (com valores), comandas para o preparo (sem valores, uma por setor) e conta da mesa (antes de pagar).
 */
class ImpressaoPdvController extends Controller
{
    public function comprovante(Request $request, Venda $venda): View|RedirectResponse
    {
        return $this->autorizado() ?? view('pdv.impressao.comprovante', [
            'venda' => $venda->load(['itens.produto', 'itens.combo', 'pagamentos.meio', 'usuario']),
            'auto' => $request->boolean('auto'),
        ]);
    }

    /**
     * Comandas para o preparo, uma por setor (cozinha, barista), sem valores:
     * todos os itens, ou só os de um lançamento (?itens=1,2,3).
     */
    public function pedido(Request $request, Venda $venda): View|RedirectResponse
    {
        $venda->load(['itens.produto', 'itens.combo']);
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('itens'))));
        $itens = $ids === [] ? $venda->itens : $venda->itens->whereIn('id', $ids)->values();
        $produtos = Produto::query()->get(['id', 'nome', 'setor_preparo'])->keyBy('id');

        $comandas = Comandas::separar(
            $itens->map(fn (VendaItem $item) => [
                'produto_id' => $item->produto_id,
                'combo' => $item->combo?->nome,
                'quantidade' => (string) $item->quantidade,
                'composicao' => $item->paraDados()->composicao,
                'observacao' => $item->observacao,
            ])->all(),
            $produtos->map(fn (Produto $produto) => $produto->setor_preparo)->all(),
        );

        return $this->autorizado() ?? view('pdv.impressao.pedido', [
            'venda' => $venda,
            'comandas' => $comandas,
            'nomes' => $produtos->map(fn (Produto $produto) => $produto->nome),
            'auto' => $request->boolean('auto'),
        ]);
    }

    /** Conta da mesa antes de pagar, opcionalmente dividida em partes iguais (?pessoas=3). */
    public function conta(Request $request, Venda $venda): View|RedirectResponse
    {
        $venda->load(['itens.produto', 'itens.combo', 'pagamentos']);
        $pessoas = max(0, min(50, $request->integer('pessoas')));
        $restante = $venda->restante();

        return $this->autorizado() ?? view('pdv.impressao.conta', [
            'venda' => $venda,
            'restante' => $restante,
            'partes' => $pessoas > 1 && $restante->isPositive() && $venda->status === StatusVenda::Aberta ? DivisaoConta::partesIguais((string) $restante, $pessoas) : [],
            'auto' => $request->boolean('auto'),
        ]);
    }

    /** Sem login: vai para o login do PDV. PDV desligado: 403. */
    private function autorizado(): ?RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->guest(filament()->getPanel('pdv')->getLoginUrl());
        }

        abort_unless(auth()->user()->ativo && Configuracao::pdvAtivo(), 403);

        return null;
    }
}
