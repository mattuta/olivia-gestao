<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto do método no livreto de cafés (caminho no disco `fotos`, em public/uploads). Coluna nova; nada existente muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metodos_preparo', function (Blueprint $table) {
            $table->string('foto')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('metodos_preparo', function (Blueprint $table) {
            $table->dropColumn('foto');
        });
    }
};
