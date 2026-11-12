<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->date('data')->index();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('compra_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->foreignId('insumo_id')->constrained('insumos')->restrictOnDelete();
            $table->foreignId('embalagem_id')->constrained('embalagens')->restrictOnDelete();
            $table->decimal('qtd_embalagens', 12, 3);
            // Cópia do conteúdo da embalagem no momento da compra: editar a embalagem não muda compras antigas
            $table->decimal('conteudo_base_snapshot', 14, 3);
            $table->decimal('quantidade_total_base', 14, 3);
            $table->decimal('preco_total', 12, 2);
            $table->decimal('custo_unitario_base', 14, 6);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_itens');
        Schema::dropIfExists('compras');
    }
};
