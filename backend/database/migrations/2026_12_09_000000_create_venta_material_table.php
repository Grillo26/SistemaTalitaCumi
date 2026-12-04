<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Venta de materiales didácticos (10.3/RF-001, RF-007, RF-008).
     *
     * La venta se crea y paga en una sola transacción. El vínculo con Pagos
     * vive en `pago.venta_material_id`; esta tabla conserva el estado
     * comercial y la idempotencia de la operación.
     */
    public function up(): void
    {
        Schema::create('venta_material', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->foreignId('paciente_id')->constrained('paciente')->restrictOnDelete();
            $table->foreignId('tutor_id')->constrained('tutor')->restrictOnDelete();
            $table->string('comprador_nombre', 200)->nullable();
            $table->decimal('total', 12, 2);
            $table->string('estado', 20)->default('pagada');
            $table->date('fecha_venta');
            $table->uuid('grupo_pago_id')->nullable();
            $table->string('clave_idempotencia', 80);
            $table->string('hash_solicitud', 64);
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('anulada_en')->nullable();
            $table->foreignId('anulada_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_anulacion')->nullable();
            $table->text('observaciones_anulacion')->nullable();
            $table->timestampsTz();

            $table->unique(['usuario_id', 'clave_idempotencia'], 'venta_material_idempotencia_uk');
            $table->index(['sucursal_id', 'fecha_venta'], 'venta_material_sucursal_fecha_idx');
            $table->index(['paciente_id', 'fecha_venta'], 'venta_material_paciente_fecha_idx');
            $table->index(['estado', 'fecha_venta'], 'venta_material_estado_fecha_idx');
            $table->index('fecha_venta');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE venta_material ADD CONSTRAINT venta_material_total_positivo CHECK (total > 0)');
        DB::statement("ALTER TABLE venta_material ADD CONSTRAINT venta_material_estado_valido CHECK (estado IN ('pagada','anulada'))");
        DB::statement('ALTER TABLE venta_material ADD CONSTRAINT venta_material_anulacion_completa CHECK (estado <> \'anulada\' OR (anulada_en IS NOT NULL AND anulada_por IS NOT NULL AND motivo_anulacion IS NOT NULL))');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_venta_material_no_delete()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Las ventas de materiales no se eliminan: se anulan con motivo (RN-007).';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_venta_material_no_delete
            BEFORE DELETE ON venta_material
            FOR EACH ROW EXECUTE FUNCTION fn_venta_material_no_delete();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_venta_material_no_delete ON venta_material');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_venta_material_no_delete()');
        }

        Schema::dropIfExists('venta_material');
    }
};
