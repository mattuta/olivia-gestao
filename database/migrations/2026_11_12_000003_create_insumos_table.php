<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('marca')->nullable();
            $table->foreignId('categoria_insumo_id')->constrained('categorias_insumo')->restrictOnDelete();
            $table->string('unidade_base', 2); // g | ml | un
            $table->decimal('densidade', 10, 4)->nullable(); // g/ml, fase futura
            // Cache recalculável; null = sem compra (custo incompleto)
            $table->decimal('custo_unitario_atual', 14, 6)->nullable();
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumos');
    }
};
