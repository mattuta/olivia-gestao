<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Só entradas e saídas avulsas; as compras e os inventários entram no saldo direto das próprias tabelas
        Schema::create('movimentos_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insumo_id')->constrained('insumos')->restrictOnDelete();
            $table->date('data');
            $table->string('tipo', 10);
            $table->decimal('quantidade', 12, 3);
            $table->string('motivo', 20);
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['insumo_id', 'data']);
        });

        Schema::create('inventarios', function (Blueprint $table) {
            $table->id();
            // contado no fim do dia
            $table->date('data')->unique();
            $table->string('status', 10)->default('aberto');
            $table->timestamp('fechado_em')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        // Uma linha por embalagem contada ("2 Caixas" + "37 un"); várias linhas do mesmo insumo são somadas
        Schema::create('inventario_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_id')->constrained('inventarios')->cascadeOnDelete();
            $table->foreignId('insumo_id')->constrained('insumos')->restrictOnDelete();
            // null = quantidade solta na unidade base
            $table->foreignId('embalagem_id')->nullable()->constrained('embalagens')->restrictOnDelete();
            $table->decimal('quantidade', 12, 3);
            $table->decimal('conteudo_base_snapshot', 14, 3)->nullable();
            $table->decimal('quantidade_base', 14, 3);
            // custo do insumo na data do inventário, gravado ao fechar (null = sem custo)
            $table->decimal('custo_unitario_base', 14, 6)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_itens');
        Schema::dropIfExists('inventarios');
        Schema::dropIfExists('movimentos_estoque');
    }
};
