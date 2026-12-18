<?php

use App\Domain\Indices\ModalidadePagamento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Comparador de maquininhas: taxas por modalidade + custos fixos de cada empresa/plano,
 * e a modalidade de cada meio de pagamento (para saber quanto passa em débito, crédito, Pix…).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maquininhas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('plano')->nullable();
            $table->decimal('taxa_debito', 6, 4)->default(0);
            $table->decimal('taxa_credito', 6, 4)->default(0);
            $table->decimal('taxa_parcelado', 6, 4)->default(0);
            $table->decimal('taxa_pix', 6, 4)->default(0);
            $table->decimal('mensalidade', 12, 2)->default(0);
            $table->decimal('preco_maquina', 12, 2)->default(0);
            $table->unsignedSmallInteger('meses_diluir')->nullable();
            $table->string('prazo_recebimento')->nullable();
            $table->date('consultado_em')->nullable();
            $table->boolean('atual')->default(false);
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::table('meios_pagamento', function (Blueprint $table) {
            $table->string('modalidade', 20)->default('fora');
        });

        foreach (DB::table('meios_pagamento')->get(['id', 'nome']) as $meio) {
            DB::table('meios_pagamento')->where('id', $meio->id)
                ->update(['modalidade' => ModalidadePagamento::pelaNome($meio->nome)->value]);
        }
    }

    public function down(): void
    {
        Schema::table('meios_pagamento', function (Blueprint $table) {
            $table->dropColumn('modalidade');
        });

        Schema::dropIfExists('maquininhas');
    }
};
