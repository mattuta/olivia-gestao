<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // usuários que já existem são o dono
            $table->string('perfil', 20)->default('dono');
            $table->boolean('ativo')->default(true);
        });

        // Registro de ações: só inserção (o model bloqueia editar e excluir)
        Schema::create('registros_atividade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acao', 20);
            $table->string('modelo', 60)->nullable();
            $table->unsignedBigInteger('modelo_id')->nullable();
            $table->string('descricao', 500);
            $table->json('alteracoes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['modelo', 'modelo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_atividade');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['perfil', 'ativo']);
        });
    }
};
