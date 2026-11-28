<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A marca é de como se compra (a embalagem), não do ingrediente: o insumo fica genérico ("Chocolate em pó")
 * e cada embalagem diz a marca ("Caixa 1 kg · Nestlé"). A marca em uso é a da última compra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('embalagens', function (Blueprint $table) {
            $table->string('marca')->nullable()->after('nome');
        });

        // Cada embalagem herda a marca que o insumo tinha
        DB::table('embalagens')->update([
            'marca' => DB::raw('(select insumos.marca from insumos where insumos.id = embalagens.insumo_id)'),
        ]);

        // A mesma embalagem pode existir em marcas diferentes (Pacote 1 kg · União e Pacote 1 kg · Caravelas)
        Schema::table('embalagens', function (Blueprint $table) {
            $table->dropUnique(['insumo_id', 'nome']);
            $table->unique(['insumo_id', 'nome', 'marca']);
        });

        Schema::table('insumos', function (Blueprint $table) {
            $table->dropColumn('marca');
        });
    }

    public function down(): void
    {
        Schema::table('insumos', function (Blueprint $table) {
            $table->string('marca')->nullable()->after('nome');
        });

        // Volta a marca da embalagem padrão (ou de qualquer uma com marca) para o insumo
        DB::table('insumos')->update([
            'marca' => DB::raw('(select embalagens.marca from embalagens where embalagens.insumo_id = insumos.id and embalagens.marca is not null order by embalagens.padrao_compra desc, embalagens.id limit 1)'),
        ]);

        Schema::table('embalagens', function (Blueprint $table) {
            $table->dropUnique(['insumo_id', 'nome', 'marca']);
            $table->unique(['insumo_id', 'nome']);
            $table->dropColumn('marca');
        });
    }
};
