<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 19d: cadastro das mesas do salão (mapa) com a reserva do dia.
 * A conta continua ligada pelo número (`vendas.mesa`); nenhuma tabela existente muda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->string('area', 40)->nullable();
            $table->unsignedSmallInteger('lugares')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->string('reserva_nome', 60)->nullable();
            $table->dateTime('reserva_em')->nullable();
            $table->string('reserva_obs')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesas');
    }
};
