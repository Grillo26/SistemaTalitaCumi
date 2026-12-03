<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Imputación de un pago a una cuota (08.05/RF-006, RN-004).
     *
     * Un pago puede dividirse entre varias cuotas; cada par
     * `(cuota_id, pago_id)` tiene su `monto`. La anulación del pago marca la
     * imputación como anulada; no se borra.
     */
    public function up(): void
    {
        Schema::create('cuota_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuota_id')->constrained('cuota')->restrictOnDelete();
            $table->foreignId('pago_id')->constrained('pago')->restrictOnDelete();
            $table->decimal('monto', 12, 2);
            $table->string('estado', 20)->default('vigente');
            $table->timestampTz('anulado_en')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_anulacion')->nullable();
            $table->timestampsTz();

            $table->unique(['cuota_id', 'pago_id'], 'cuota_pago_cuota_pago_uk');
            $table->index(['pago_id', 'estado'], 'cuota_pago_pago_estado_idx');
            $table->index(['cuota_id', 'estado'], 'cuota_pago_cuota_estado_idx');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE cuota_pago ADD CONSTRAINT cuota_pago_estado_valido CHECK (estado IN ('vigente','anulado'))");
        DB::statement('ALTER TABLE cuota_pago ADD CONSTRAINT cuota_pago_monto_positivo CHECK (monto > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cuota_pago');
    }
};
