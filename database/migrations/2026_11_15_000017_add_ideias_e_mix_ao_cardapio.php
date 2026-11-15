<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Item do rascunho = produto (produto_id) ou ideia (nome_ideia, custo_estimado opcional); quantidade_dia = mix estimado
        Schema::table('cardapio_itens', function (Blueprint $table) {
            $table->foreignId('produto_id')->nullable()->change();
            $table->string('nome_ideia')->nullable()->after('produto_id');
            $table->decimal('custo_estimado', 14, 6)->nullable()->after('nome_ideia');
            $table->decimal('quantidade_dia', 12, 3)->nullable()->after('preco_planejado');
        });
    }

    public function down(): void
    {
        Schema::table('cardapio_itens', function (Blueprint $table) {
            $table->dropColumn(['nome_ideia', 'custo_estimado', 'quantidade_dia']);
        });
    }
};
