<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuotas de un plan (08.05/RF-004, RF-005, RF-010, RN-003, RN-008).
     *
     * `monto_pagado` es un caché de las imputaciones vigentes. `vencida` no
     * se almacena: se deriva de la fecha y el saldo en la capa de lectura.
     */
    public function up(): void
    {
        Schema::create('cuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_cuotas_id')->constrained('plan_cuotas')->restrictOnDelete();
            $table->unsignedInteger('numero');
            $table->decimal('monto', 12, 2);
            $table->decimal('monto_pagado', 12, 2)->default(0);
            $table->date('fecha_vencimiento');
            $table->string('estado', 20)->default('pendiente');
            $table->text('motivo_anulacion')->nullable();
            $table->timestampTz('anulada_en')->nullable();
            $table->foreignId('anulada_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->unique(['plan_cuotas_id', 'numero'], 'cuota_plan_numero_uk');
            $table->index(['plan_cuotas_id', 'estado'], 'cuota_plan_estado_idx');
            $table->index(['fecha_vencimiento', 'estado'], 'cuota_vencimiento_estado_idx');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE cuota ADD CONSTRAINT cuota_estado_valido CHECK (estado IN ('pendiente','parcial','pagada','anulada'))");
        DB::statement('ALTER TABLE cuota ADD CONSTRAINT cuota_monto_positivo CHECK (monto > 0)');
        DB::statement('ALTER TABLE cuota ADD CONSTRAINT cuota_monto_pagado_no_negativo CHECK (monto_pagado >= 0)');
        DB::statement('ALTER TABLE cuota ADD CONSTRAINT cuota_monto_pagado_no_excede CHECK (monto_pagado <= monto)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cuota');
    }
};
