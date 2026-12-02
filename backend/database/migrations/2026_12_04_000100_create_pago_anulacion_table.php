<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro 1:1 de la anulación de un pago (08.04/RF-001, RF-009, RF-016,
     * RN-005, RN-011).
     *
     * El pago conserva su estado y sus columnas de anulación (08.01). Esta
     * tabla guarda el motivo del catálogo, las observaciones, los snapshots de
     * saldo y la imputación a caja. `UNIQUE(pago_id)` es el respaldo de RF-011
     * además del bloqueo de la fila del pago.
     *
     * `caja_id` puede ser NULL cuando la caja de imputación todavía no existe;
     * en ese caso `caja_estado_snapshot = 'sin_caja'` y el ajuste aparece
     * cuando la caja se abra o se consulte.
     */
    public function up(): void
    {
        Schema::create('pago_anulacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pago_id')->unique()->constrained('pago')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->foreignId('paciente_id')->constrained('paciente')->restrictOnDelete();
            $table->string('paciente_codigo_snapshot', 30)->nullable();
            $table->foreignId('motivo_id')->constrained('motivo_anulacion')->restrictOnDelete();
            $table->string('motivo_codigo_snapshot', 30);
            $table->string('motivo_nombre_snapshot', 100);
            $table->text('observaciones')->nullable();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('usuario_nombre_snapshot', 255);
            $table->timestampTz('anulado_en');
            $table->date('fecha_imputacion');
            $table->boolean('es_ajuste')->default(false);
            $table->foreignId('caja_id')->nullable()->constrained('caja')->restrictOnDelete();
            $table->string('caja_estado_snapshot', 20);
            $table->decimal('saldo_antes', 12, 2);
            $table->decimal('saldo_despues', 12, 2);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['sucursal_id', 'anulado_en'], 'pago_anulacion_sucursal_anulado_idx');
            $table->index(['sucursal_id', 'fecha_imputacion'], 'pago_anulacion_sucursal_imputacion_idx');
            $table->index('motivo_id', 'pago_anulacion_motivo_idx');
            $table->index(['paciente_id', 'anulado_en'], 'pago_anulacion_paciente_idx');
            $table->index('usuario_id', 'pago_anulacion_usuario_idx');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE pago_anulacion ADD CONSTRAINT pago_anulacion_caja_estado_valido CHECK (caja_estado_snapshot IN ('sin_caja','abierta','cerrada'))");
        DB::statement('ALTER TABLE pago_anulacion ADD CONSTRAINT pago_anulacion_saldo_antes_no_negativo CHECK (saldo_antes >= 0)');
        DB::statement('ALTER TABLE pago_anulacion ADD CONSTRAINT pago_anulacion_saldo_despues_no_negativo CHECK (saldo_despues >= 0)');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_pago_anulacion_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Las anulaciones de pago son inmutables: no se editan ni se eliminan (08.04/RN-008).';
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_pago_anulacion_inmutable
            BEFORE UPDATE OR DELETE ON pago_anulacion
            FOR EACH ROW EXECUTE FUNCTION fn_pago_anulacion_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_pago_anulacion_inmutable ON pago_anulacion');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_pago_anulacion_inmutable()');
        }

        Schema::dropIfExists('pago_anulacion');
    }
};
