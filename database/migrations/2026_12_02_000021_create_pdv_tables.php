<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PDV (fase 19): só tabelas novas. O único contato com o resto é o fechamento do dia gerado ao fechar o caixa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caixas', function (Blueprint $table) {
            $table->id();
            $table->dateTime('aberto_em');
            // null = aberto (um aberto por vez)
            $table->dateTime('fechado_em')->nullable();
            $table->foreignId('user_abertura_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_fechamento_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('fundo_troco', 12, 2)->default(0);
            $table->decimal('dinheiro_contado', 12, 2)->nullable();
            // fechamento gerado por este caixa; o fechamento não sabe do PDV
            $table->foreignId('fechamento_diario_id')->nullable()->constrained('fechamentos_diarios')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('caixa_movimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caixa_id')->constrained('caixas')->cascadeOnDelete();
            $table->string('tipo', 15); // sangria | suprimento
            $table->decimal('valor', 12, 2);
            $table->string('motivo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caixa_id')->constrained('caixas')->restrictOnDelete();
            $table->unsignedInteger('numero'); // sequencial do dia
            $table->string('status', 15); // aberta | paga | cancelada
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('desconto', 12, 2)->default(0); // desconto da venda (rateado nos itens)
            $table->decimal('total', 12, 2)->default(0);
            $table->string('motivo_cancelamento')->nullable();
            $table->foreignId('cancelada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('pago_em')->nullable();
            $table->timestamps();

            $table->index(['caixa_id', 'status']);
        });

        Schema::create('venda_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venda_id')->constrained('vendas')->cascadeOnDelete();
            // exatamente um dos dois; produto e combo com venda não podem ser excluídos
            $table->foreignId('produto_id')->nullable()->constrained('produtos')->restrictOnDelete();
            $table->foreignId('combo_id')->nullable()->constrained('combos')->restrictOnDelete();
            $table->decimal('quantidade', 12, 3);
            $table->decimal('preco_unitario', 12, 2); // cópia do preço na hora da venda
            $table->decimal('desconto', 12, 2)->default(0); // desconto do item
            $table->decimal('desconto_rateado', 12, 2)->default(0); // parte do desconto da venda
            $table->decimal('valor', 12, 2);
            // cópia do custo na hora da venda (null = custo incompleto), para o CMV praticado
            $table->decimal('custo_unitario', 14, 6)->nullable();
            // só combo: [{produto_id, quantidade}] gravado na venda
            $table->json('composicao')->nullable();
            $table->string('observacao')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('venda_pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venda_id')->constrained('vendas')->cascadeOnDelete();
            $table->foreignId('meio_pagamento_id')->constrained('meios_pagamento')->restrictOnDelete();
            $table->decimal('valor', 12, 2);
            $table->decimal('valor_recebido', 12, 2)->nullable(); // só dinheiro (troco = recebido − valor)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venda_pagamentos');
        Schema::dropIfExists('venda_itens');
        Schema::dropIfExists('vendas');
        Schema::dropIfExists('caixa_movimentos');
        Schema::dropIfExists('caixas');
    }
};
