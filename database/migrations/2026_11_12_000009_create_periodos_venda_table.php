<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos_venda', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('vendas_periodo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_venda_id')->constrained('periodos_venda')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->decimal('quantidade', 12, 3);
            $table->timestamps();

            $table->unique(['periodo_venda_id', 'produto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendas_periodo');
        Schema::dropIfExists('periodos_venda');
    }
};
