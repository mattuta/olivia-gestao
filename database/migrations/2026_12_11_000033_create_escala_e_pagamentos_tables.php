<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 21c: escala (turnos com ponto), lançamentos avulsos (extras e descontos) e o pagamento fechado do mês.
 * Só tabelas novas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escala_turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colaborador_id')->constrained('colaboradores')->restrictOnDelete();
            $table->date('data')->index();
            $table->string('inicio', 5);
            $table->string('fim', 5);
            $table->unsignedSmallInteger('intervalo_minutos')->default(0);
            $table->decimal('horas', 5, 2);
            $table->string('presenca', 10)->nullable();
            $table->decimal('horas_reais', 5, 2)->nullable();
            $table->string('observacao')->nullable();
            $table->timestamps();
        });

        Schema::create('colaborador_lancamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colaborador_id')->constrained('colaboradores')->restrictOnDelete();
            $table->date('data');
            $table->string('tipo', 10);
            $table->string('descricao');
            $table->decimal('valor', 12, 2);
            $table->timestamps();
        });

        Schema::create('colaborador_pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colaborador_id')->constrained('colaboradores')->restrictOnDelete();
            $table->string('competencia', 7);
            $table->date('data_pagamento');
            $table->string('meio', 40)->nullable();
            $table->decimal('base', 12, 2);
            $table->decimal('extras', 12, 2);
            $table->decimal('descontos', 12, 2);
            $table->decimal('total', 12, 2);
            $table->json('detalhes');
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['colaborador_id', 'competencia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colaborador_pagamentos');
        Schema::dropIfExists('colaborador_lancamentos');
        Schema::dropIfExists('escala_turnos');
    }
};
