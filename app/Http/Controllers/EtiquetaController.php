<?php

namespace App\Http\Controllers;

use App\Models\LoteProducao;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Etiqueta de 58 mm do que é feito na casa: nome, feito em, validade e quem fez (alimento manipulado).
 * Não depende do PDV: só de login.
 */
class EtiquetaController extends Controller
{
    public function __invoke(Request $request, LoteProducao $lote): View|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->guest(filament()->getPanel('admin')->getLoginUrl());
        }

        abort_unless(auth()->user()->ativo, 403);

        return view('pdv.impressao.etiqueta', [
            'lote' => $lote->load('usuario'),
            'auto' => $request->boolean('auto'),
        ]);
    }
}
