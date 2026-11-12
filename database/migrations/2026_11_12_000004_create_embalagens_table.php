<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('embalagens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insumo_id')->constrained('insumos')->cascadeOnDelete();
            $table->string('nome');
            $table->decimal('quantidade_contida', 12, 3)->nullable(); // null enquanto pendente
            // Exatamente um dos dois: unidade (g, kg, ml, l, un) ou outra embalagem do mesmo insumo
            $table->string('unidade_contida', 2)->nullable();
            $table->foreignId('embalagem_filha_id')->nullable()->constrained('embalagens')->restrictOnDelete();
            $table->decimal('conteudo_base', 14, 3)->nullable(); // cache recalculável
            $table->boolean('padrao_compra')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['insumo_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('embalagens');
    }
};
