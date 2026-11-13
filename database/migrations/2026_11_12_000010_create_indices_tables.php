<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contas_fixas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('categoria')->nullable();
            $table->decimal('valor', 12, 2);
            $table->string('recorrencia', 10)->default('mensal');
            $table->date('vigencia_inicio');
            $table->date('vigencia_fim')->nullable();
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('equipamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->decimal('valor_compra', 12, 2);
            $table->date('data_aquisicao');
            $table->unsignedInteger('vida_util_meses');
            $table->boolean('entra_no_pe')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('meios_pagamento', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->decimal('taxa_percentual', 6, 4)->default(0);
            $table->decimal('participacao_estimada', 6, 4)->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('calendario_excecoes', function (Blueprint $table) {
            $table->id();
            $table->date('data')->unique();
            $table->boolean('aberto')->default(false);
            $table->string('motivo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendario_excecoes');
        Schema::dropIfExists('meios_pagamento');
        Schema::dropIfExists('equipamentos');
        Schema::dropIfExists('contas_fixas');
    }
};
