<?php

use App\Http\Controllers\EtiquetaController;
use App\Http\Controllers\ImpressaoPdvController;
use App\Http\Controllers\ReciboEquipeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Impressos do PDV (58 mm, pelo navegador); o controller confere login e PDV ligado
Route::prefix('imprimir')->name('pdv.imprimir.')->controller(ImpressaoPdvController::class)->group(function () {
    Route::get('comprovante/{venda}', 'comprovante')->name('comprovante');
    Route::get('pedido/{venda}', 'pedido')->name('pedido');
    Route::get('conta/{venda}', 'conta')->name('conta');
});

// Etiqueta do que é feito na casa (58 mm); só precisa de login, o PDV pode estar desligado
Route::get('imprimir/etiqueta/{lote}', EtiquetaController::class)->name('etiqueta');

// Recibo do pagamento da equipe (A4); só o dono
Route::get('imprimir/recibo-equipe/{pagamento}', ReciboEquipeController::class)->name('equipe.recibo');
