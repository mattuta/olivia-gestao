<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Validade do que é feito na casa (fase 20b): prazo na ficha e o registro de cada lote feito.
 * Coluna nova e opcional nas fichas e tabela nova; nada existente muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->unsignedSmallInteger('validade_dias')->nullable();
        });

        Schema::table('preparacoes', function (Blueprint $table) {
            $table->unsignedSmallInteger('validade_dias')->nullable();
        });

        Schema::create('lotes_producao', function (Blueprint $table) {
            $table->id();
            // produto ou preparação (aliases do morph map); sem FK, como os componentes
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->string('nome', 255); // cópia: a etiqueta e a lista não mudam se a ficha mudar de nome
            $table->decimal('quantidade', 12, 3)->nullable();
            $table->string('unidade', 10)->nullable();
            $table->date('feito_em');
            $table->date('validade')->index();
            $table->string('observacao', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // "Acabou" ou "Descartado": sai da lista e dos avisos
            $table->dateTime('encerrado_em')->nullable();
            $table->boolean('descartado')->default(false);
            $table->timestamps();

            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes_producao');

        Schema::table('preparacoes', function (Blueprint $table) {
            $table->dropColumn('validade_dias');
        });

        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('validade_dias');
        });
    }
};
