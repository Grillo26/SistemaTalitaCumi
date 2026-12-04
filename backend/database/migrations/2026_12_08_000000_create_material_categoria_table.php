<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Categorías globales de materiales didácticos (10.2/RF-002).
     *
     * No se eliminan: se activan o desactivan.
     */
    public function up(): void
    {
        Schema::create('material_categoria', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->index('activo');
        });

        DB::statement(
            'CREATE UNIQUE INDEX material_categoria_nombre_normalizado_uk '
            .'ON material_categoria ((lower(trim(nombre))))',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('material_categoria');
    }
};
