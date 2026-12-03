<?php

namespace App\Http\Controllers;

use App\Domain\Vendas\DivisaoConta;
use App\Domain\Vendas\StatusVenda;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Models\Venda;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Impressos do PDV para impressora térmica de 58 mm, pelo navegador (seção 15.9). Não são documento fiscal.
 * Comprovante (com valores), pedido para o preparo (sem valores) e conta da mesa (antes de pagar).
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

    /** Pedido para o preparo: todos os itens, ou só os de um lançamento (?itens=1,2,3). */
    public function pedido(Request $request, Venda $venda): View|RedirectResponse
    {
        $venda->load(['itens.produto', 'itens.combo']);
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('itens'))));
        $itens = $ids === [] ? $venda->itens : $venda->itens->whereIn('id', $ids)->values();

        return $this->autorizado() ?? view('pdv.impressao.pedido', [
            'venda' => $venda,
            'itens' => $itens,
            'produtos' => Produto::query()->pluck('nome', 'id'),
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
