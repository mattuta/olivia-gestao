<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 21b: login por usuário (sem e-mail) e PIN para trocar de operador no PDV.
 * Colunas novas; o e-mail passa a ser opcional (quem já tem continua entrando com ele).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('usuario', 30)->nullable()->unique();
            $table->string('pin')->nullable();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['usuario']);
            $table->dropColumn(['usuario', 'pin']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
