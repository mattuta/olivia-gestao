<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rascunho único do próximo cardápio: só vale para os produtos depois de "Aplicar"
        Schema::create('cardapio_secoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('cardapio_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cardapio_secao_id')->constrained('cardapio_secoes')->cascadeOnDelete();
            // produto excluído sai do rascunho
            $table->foreignId('produto_id')->unique()->constrained('produtos')->cascadeOnDelete();
            $table->decimal('preco_planejado', 12, 2)->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cardapio_itens');
        Schema::dropIfExists('cardapio_secoes');
    }
};
