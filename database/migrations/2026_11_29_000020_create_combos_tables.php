<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Combo = produtos vendidos juntos por um preço; o custo sai das fichas a cada consulta (nada é cacheado)
        Schema::create('combos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->decimal('preco_venda', 12, 2)->default(0);
            $table->decimal('cmv_alvo', 6, 4);
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('combo_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_id')->constrained('combos')->cascadeOnDelete();
            // produto em combo não pode ser excluído (só desativado)
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->decimal('quantidade', 12, 3);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['combo_id', 'produto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_itens');
        Schema::dropIfExists('combos');
    }
};
