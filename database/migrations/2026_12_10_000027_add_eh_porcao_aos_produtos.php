<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "É porção" na ficha de venda: no Cardápio da loja, as unidades vêm antes das porções em cada categoria.
 * Coluna nova; nada existente muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->boolean('eh_porcao')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('eh_porcao');
        });
    }
};
