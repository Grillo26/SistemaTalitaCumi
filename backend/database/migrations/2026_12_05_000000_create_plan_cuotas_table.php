<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plan de cuotas de una inscripción o paquete (08.05/RF-001, RF-002,
     * RN-001, RN-002, RN-010).
     *
     * El plan conserva snapshots de sucursal, paciente y tutor para listados
     * sin N+1. `monto_pagado`, `monto_anulado` y `saldo_pendiente` son cachés
     * mantenidos por las Actions; la fuente de verdad son `cuota_pago` y
     * `cuota`. Solo puede existir un plan activo por entidad.
     */
    public function up(): void
    {
        Schema::create('plan_cuotas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_entidad', 30);
            $table->unsignedBigInteger('entidad_id');
            $table->string('entidad_referencia_snapshot', 255);
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->string('sucursal_codigo_snapshot', 50);
            $table->string('sucursal_nombre_snapshot', 150);
            $table->foreignId('paciente_id')->constrained('paciente')->restrictOnDelete();
            $table->string('paciente_codigo_snapshot', 30)->nullable();
            $table->string('paciente_nombre_snapshot', 255);
            $table->foreignId('tutor_id')->constrained('tutor')->restrictOnDelete();
            $table->string('tutor_nombre_snapshot', 255);
            $table->decimal('monto_total', 12, 2);
            $table->decimal('monto_pagado', 12, 2)->default(0);
            $table->decimal('monto_anulado', 12, 2)->default(0);
            $table->decimal('saldo_pendiente', 12, 2);
            $table->string('estado', 20)->default('activo');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->timestampTz('anulado_en')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_anulacion')->nullable();
            $table->timestampsTz();

            $table->index(['sucursal_id', 'estado'], 'plan_cuotas_sucursal_estado_idx');
            $table->index(['paciente_id', 'estado'], 'plan_cuotas_paciente_estado_idx');
            $table->index('created_at', 'plan_cuotas_created_idx');
        });

        DB::statement(
            "CREATE UNIQUE INDEX plan_cuotas_activo_uk ON plan_cuotas (tipo_entidad, entidad_id) WHERE estado = 'activo'"
        );

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_tipo_entidad_valido CHECK (tipo_entidad IN ('inscripcion_sala','paquete_sesiones'))");
        DB::statement("ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_estado_valido CHECK (estado IN ('activo','completado','anulado'))");
        DB::statement('ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_monto_total_positivo CHECK (monto_total > 0)');
        DB::statement('ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_monto_pagado_no_negativo CHECK (monto_pagado >= 0)');
        DB::statement('ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_monto_anulado_no_negativo CHECK (monto_anulado >= 0)');
        DB::statement('ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_saldo_no_negativo CHECK (saldo_pendiente >= 0)');
        DB::statement('ALTER TABLE plan_cuotas ADD CONSTRAINT plan_cuotas_version_positiva CHECK (version >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_cuotas');
    }
};
