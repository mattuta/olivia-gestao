<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fechamentos_diarios', function (Blueprint $table) {
            $table->id();
            $table->date('data')->unique();
            $table->decimal('faturamento_total', 12, 2);
            $table->unsignedInteger('num_vendas')->nullable();
            $table->decimal('horas_abertas', 5, 2)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('fechamento_pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fechamento_diario_id')->constrained('fechamentos_diarios')->cascadeOnDelete();
            $table->foreignId('meio_pagamento_id')->constrained('meios_pagamento')->restrictOnDelete();
            $table->decimal('valor', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['fechamento_diario_id', 'meio_pagamento_id']);
        });

        Schema::create('fechamento_vendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fechamento_diario_id')->constrained('fechamentos_diarios')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->decimal('quantidade', 12, 3);
            $table->timestamps();

            $table->unique(['fechamento_diario_id', 'produto_id']);
        });

        Schema::create('producao_sobras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fechamento_diario_id')->constrained('fechamentos_diarios')->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->decimal('produzido', 12, 3)->default(0);
            $table->decimal('sobra', 12, 3)->default(0);
            $table->string('destino', 15)->default('descarte');
            // custo unitário do produto no dia (cópia), para a perda real não mudar com custos futuros
            $table->decimal('custo_unitario', 14, 6)->default(0);
            $table->timestamps();
        });

        Schema::table('periodos_venda', function (Blueprint $table) {
            // período mantido pelo sistema com as vendas por produto dos fechamentos do mês
            $table->boolean('automatico')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('periodos_venda', function (Blueprint $table) {
            $table->dropColumn('automatico');
        });

        Schema::dropIfExists('producao_sobras');
        Schema::dropIfExists('fechamento_vendas');
        Schema::dropIfExists('fechamento_pagamentos');
        Schema::dropIfExists('fechamentos_diarios');
    }
};
