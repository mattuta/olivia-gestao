<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Livreto de cafés: métodos de preparo (V60, B75, prensa…), os cafés especiais de cada mês e
 * em quais métodos cada café é servido (com a ficha de venda opcional, para o preço).
 * Só tabelas novas; nada existente muda e nada entra em cálculo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metodos_preparo', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('subtitulo')->nullable();
            $table->text('descricao')->nullable();
            $table->text('historia')->nullable();
            $table->string('moagem')->nullable();
            $table->string('proporcao')->nullable();
            $table->string('tempo')->nullable();
            $table->string('temperatura')->nullable();
            $table->string('perfil')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('cafes_especiais', function (Blueprint $table) {
            $table->id();
            $table->string('mes', 7)->index();
            $table->string('nome');
            $table->string('produtor')->nullable();
            $table->string('regiao')->nullable();
            $table->string('variedade')->nullable();
            $table->string('processo')->nullable();
            $table->string('altitude')->nullable();
            $table->string('torra')->nullable();
            $table->string('notas')->nullable();
            $table->decimal('pontuacao', 4, 1)->nullable();
            $table->text('descricao')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('cafe_experiencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_especial_id')->constrained('cafes_especiais')->cascadeOnDelete();
            $table->foreignId('metodo_preparo_id')->constrained('metodos_preparo')->restrictOnDelete();
            $table->foreignId('produto_id')->nullable()->constrained('produtos')->nullOnDelete();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['cafe_especial_id', 'metodo_preparo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_experiencias');
        Schema::dropIfExists('cafes_especiais');
        Schema::dropIfExists('metodos_preparo');
    }
};
