<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo cerrado y configurable de motivos de anulación
     * (08.04/RF-002, RNF-011).
     *
     * `otro` exige observaciones (`requiere_observacion`). El catálogo no se
     * borra: se activa o desactiva. Los códigos son estables y los snapshots de
     * `pago_anulacion` conservan el nombre histórico.
     */
    public function up(): void
    {
        Schema::create('motivo_anulacion', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('requiere_observacion')->default(false);
            $table->boolean('activo')->default(true);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motivo_anulacion');
    }
};
