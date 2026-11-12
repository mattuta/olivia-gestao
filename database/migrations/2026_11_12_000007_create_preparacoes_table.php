<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preparacoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->text('descricao')->nullable();
            $table->text('modo_preparo')->nullable();
            $table->decimal('rendimento_qtd', 12, 3);
            $table->string('rendimento_unidade', 2); // g, kg, ml, l, un
            // Caches recalculáveis (CustoFichaService)
            $table->decimal('custo_lote', 14, 6)->default(0);
            // 10 casas: o custo por ml de um lote (ex.: 0,0032985) precisa de mais que 6
            $table->decimal('custo_unitario_base', 20, 10)->default(0);
            $table->boolean('custo_incompleto')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('componentes', function (Blueprint $table) {
            $table->id();
            $table->morphs('dono'); // preparacao | produto (fase 3)
            $table->morphs('item'); // insumo | preparacao
            $table->decimal('quantidade', 12, 3);
            $table->string('unidade', 2);
            $table->decimal('fator_correcao', 6, 3)->default(1);
            $table->unsignedInteger('ordem')->default(0);
            $table->string('observacao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('componentes');
        Schema::dropIfExists('preparacoes');
    }
};
