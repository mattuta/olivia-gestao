<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            // item feito antes de abrir (pão de queijo, bolo): entra na sugestão de produção do dia
            $table->boolean('producao_antecipada')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('producao_antecipada');
        });
    }
};
