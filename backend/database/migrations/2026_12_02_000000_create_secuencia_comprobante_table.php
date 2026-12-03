<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contador de comprobantes de anulación por sucursal (08.02/RN-008, RT-002).
     *
     * El comprobante de pago usa el número del pago. Este contador solo se usa
     * para anulaciones y se bloquea con lockForUpdate en la misma transacción.
     */
    public function up(): void
    {
        Schema::create('secuencia_comprobante', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->string('tipo', 20)->default('anulacion');
            $table->unsignedInteger('ultimo_numero')->default(0);
            $table->primary(['sucursal_id', 'tipo']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE secuencia_comprobante ADD CONSTRAINT secuencia_comprobante_tipo_valido CHECK (tipo IN ('anulacion'))");
            DB::statement('ALTER TABLE secuencia_comprobante ADD CONSTRAINT secuencia_comprobante_no_negativa CHECK (ultimo_numero >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencia_comprobante');
    }
};
