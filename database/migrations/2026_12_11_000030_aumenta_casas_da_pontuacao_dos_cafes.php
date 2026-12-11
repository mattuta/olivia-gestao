<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pontuação do café com 2 casas (84,25 pontos): decimal(4,1) → decimal(5,2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafes_especiais', function (Blueprint $table) {
            $table->decimal('pontuacao', 5, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('cafes_especiais', function (Blueprint $table) {
            $table->decimal('pontuacao', 4, 1)->nullable()->change();
        });
    }
};
