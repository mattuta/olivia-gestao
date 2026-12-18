<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custo projetado do insumo ainda não comprado: preço estimado de uma embalagem → custo por unidade base.
 * Só vale enquanto não há compra; a embalagem fica sem FK (apagá-la não muda o custo já projetado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insumos', function (Blueprint $table) {
            $table->decimal('custo_projetado', 14, 6)->nullable();
            $table->decimal('preco_projetado', 12, 2)->nullable();
            $table->unsignedBigInteger('embalagem_projetada_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('insumos', function (Blueprint $table) {
            $table->dropColumn(['custo_projetado', 'preco_projetado', 'embalagem_projetada_id']);
        });
    }
};
