<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 21a: ficha do colaborador (pessoa da equipe, com ou sem login) e a remuneração com vigência.
 * Só tabelas novas; `users` não muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colaboradores', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('apelido', 60)->nullable();
            $table->string('funcao', 60)->nullable();
            $table->string('telefone', 30)->nullable();
            $table->string('cpf', 11)->nullable()->unique();
            $table->string('chave_pix')->nullable();
            $table->string('contato_emergencia')->nullable();
            $table->date('admissao')->nullable();
            $table->date('desligamento')->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('colaborador_remuneracoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colaborador_id')->constrained('colaboradores')->cascadeOnDelete();
            $table->string('forma', 10);
            $table->decimal('valor', 12, 2);
            $table->decimal('encargos_percentual', 6, 4)->default(0);
            $table->date('vigencia_inicio');
            $table->date('vigencia_fim')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colaborador_remuneracoes');
        Schema::dropIfExists('colaboradores');
    }
};
