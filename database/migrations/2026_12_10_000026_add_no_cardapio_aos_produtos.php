<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sinalizador "Cardápio" na ficha de venda: marca o que está no cardápio (livro verde na lista).
 * Coluna nova; nada existente muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->boolean('no_cardapio')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('no_cardapio');
        });
    }
};
