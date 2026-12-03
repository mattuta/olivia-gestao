<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mesas do PDV (fase 19c): a conta da mesa é uma venda `aberta` com o número da mesa.
 * Só tabelas do PDV; nada do resto do sistema muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendas', function (Blueprint $table) {
            // número da mesa (livre: "7", "Varanda 2"); null = balcão
            $table->string('mesa', 30)->nullable()->after('numero');
        });

        Schema::table('venda_itens', function (Blueprint $table) {
            // conta dividida por itens: quando a parte deste item foi paga
            $table->dateTime('pago_em')->nullable()->after('ordem');
        });
    }

    public function down(): void
    {
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->dropColumn('pago_em');
        });

        Schema::table('vendas', function (Blueprint $table) {
            $table->dropColumn('mesa');
        });
    }
};
