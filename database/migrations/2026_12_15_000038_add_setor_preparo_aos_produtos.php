<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Setor de preparo do produto (cozinha | barista | nenhum): cada setor recebe a sua comanda no PDV.
     */
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->string('setor_preparo', 10)->default('cozinha')->after('subcategoria');
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('setor_preparo');
        });
    }
};
