<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('categoria')->nullable()->index(); // Bebidas quentes, Salgados, Doces…
            $table->string('porcao_descricao')->nullable(); // "100 ml", "1 fatia"
            $table->decimal('rendimento', 12, 3)->default(1);
            $table->decimal('preco_venda', 12, 2)->default(0);
            $table->decimal('cmv_alvo', 6, 4); // fração: 0.2500 = 25%
            // Caches recalculáveis (CustoFichaService)
            $table->decimal('custo_unitario', 14, 6)->default(0);
            $table->decimal('cmv_percentual', 6, 4)->nullable();
            $table->string('status_cmv', 20)->nullable();
            $table->boolean('custo_incompleto')->default(false);
            $table->text('modo_preparo')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('custos_adicionais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->string('descricao');
            $table->decimal('valor', 12, 4);
            $table->boolean('entra_no_cmv')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custos_adicionais');
        Schema::dropIfExists('produtos');
    }
};
