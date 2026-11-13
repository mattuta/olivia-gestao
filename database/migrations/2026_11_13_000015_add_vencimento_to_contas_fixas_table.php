<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contas_fixas', function (Blueprint $table) {
            $table->unsignedTinyInteger('dia_vencimento')->nullable();
            // só anual: mês do vencimento (null = mês do início da vigência)
            $table->unsignedTinyInteger('mes_vencimento')->nullable();
            $table->unsignedTinyInteger('dia_desconto')->nullable();
            $table->decimal('valor_com_desconto', 12, 2)->nullable();
        });

        Schema::create('pagamentos_contas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_fixa_id')->constrained('contas_fixas')->restrictOnDelete();
            $table->string('competencia', 7); // "2026-11"
            $table->date('data');
            $table->decimal('valor', 12, 2);
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['conta_fixa_id', 'competencia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos_contas');

        Schema::table('contas_fixas', function (Blueprint $table) {
            $table->dropColumn(['dia_vencimento', 'mes_vencimento', 'dia_desconto', 'valor_com_desconto']);
        });
    }
};
