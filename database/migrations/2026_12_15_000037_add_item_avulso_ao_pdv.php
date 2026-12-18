<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Item avulso do PDV: sem produto nem combo, com a descrição digitada na hora (o preço já fica em preco_unitario).
     */
    public function up(): void
    {
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->string('descricao', 60)->nullable()->after('combo_id');
        });
    }

    public function down(): void
    {
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->dropColumn('descricao');
        });
    }
};
