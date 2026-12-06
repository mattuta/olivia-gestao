<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Validade (fase 20): a data de validade do que chegou numa compra e quando foi marcado que acabou.
 * Só colunas novas e opcionais; compras antigas ficam sem validade e não aparecem nos avisos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compra_itens', function (Blueprint $table) {
            $table->date('validade')->nullable()->index();
            // "Já acabou" ou descartado: sai dos avisos
            $table->dateTime('validade_encerrada_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('compra_itens', function (Blueprint $table) {
            $table->dropIndex(['validade']);
            $table->dropColumn(['validade', 'validade_encerrada_em']);
        });
    }
};
