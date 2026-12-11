<?php

namespace App\Http\Controllers;

use App\Models\ColaboradorPagamento;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Recibo do pagamento da equipe (fase 21c), em A4 pelo navegador, para a pessoa assinar. Só o dono.
 */
class ReciboEquipeController extends Controller
{
    public function __invoke(Request $request, ColaboradorPagamento $pagamento): View|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->guest(filament()->getPanel('admin')->getLoginUrl());
        }

        abort_unless(auth()->user()->ativo && auth()->user()->ehDono(), 403);

        return view('equipe.recibo', [
            'pagamento' => $pagamento->load('colaborador'),
            'auto' => $request->boolean('auto'),
        ]);
    }
}
