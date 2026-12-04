<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Categorías globales del inventario general (10.1/RF-002).
     *
     * Las categorías no se eliminan: se desactivan. El índice normalizado
     * impide duplicados por mayúsculas o espacios externos.
     */
    public function up(): void
    {
        Schema::create('inventario_categoria', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->index('activo');
        });

        DB::statement(
            'CREATE UNIQUE INDEX inventario_categoria_nombre_normalizado_uk '
            .'ON inventario_categoria ((lower(trim(nombre))))',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_categoria');
    }
};
