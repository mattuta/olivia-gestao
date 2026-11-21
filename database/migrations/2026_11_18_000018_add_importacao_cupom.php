<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fornecedor achado pelo CNPJ do emitente do cupom
        Schema::table('fornecedores', function (Blueprint $table) {
            $table->string('cnpj', 14)->nullable()->unique()->after('nome');
        });

        // Chave da NFC-e importada: o mesmo cupom não entra duas vezes
        Schema::table('compras', function (Blueprint $table) {
            $table->string('chave_acesso', 44)->nullable()->unique()->after('fornecedor_id');
        });

        // De-para aprendido: item do cupom (CNPJ + código) → embalagem cadastrada, ou ignorar
        Schema::create('cupom_mapeamentos', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj', 14);
            $table->string('codigo');
            $table->string('descricao');
            $table->foreignId('embalagem_id')->nullable()->constrained('embalagens')->cascadeOnDelete();
            $table->decimal('fator', 14, 6)->nullable();
            $table->boolean('ignorar')->default(false);
            $table->timestamps();
            $table->unique(['cnpj', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cupom_mapeamentos');

        Schema::table('compras', function (Blueprint $table) {
            $table->dropUnique(['chave_acesso']);
            $table->dropColumn('chave_acesso');
        });

        Schema::table('fornecedores', function (Blueprint $table) {
            $table->dropUnique(['cnpj']);
            $table->dropColumn('cnpj');
        });
    }
};
