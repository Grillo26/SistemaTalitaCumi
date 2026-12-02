<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Caja diaria por sucursal (08.03/RF-001, RF-002, RN-001).
     *
     * La fila representa el ciclo operativo actual. Los cierres históricos
     * viven en `caja_cierre` y son inmutables.
     */
    public function up(): void
    {
        Schema::create('caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->date('fecha');
            $table->decimal('monto_inicial', 12, 2)->default(0);
            $table->decimal('monto_contado', 12, 2)->nullable();
            $table->decimal('diferencia', 12, 2)->nullable();
            $table->string('estado', 20)->default('abierta');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('abierta_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('cerrada_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('abierta_en')->useCurrent();
            $table->timestampTz('cerrada_en')->nullable();
            $table->foreignId('reabierta_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('reabierta_en')->nullable();
            $table->text('reapertura_motivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->unique(['sucursal_id', 'fecha'], 'caja_sucursal_fecha_uk');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE caja ADD CONSTRAINT caja_estado_valido CHECK (estado IN ('abierta','cerrada'))");
        DB::statement('ALTER TABLE caja ADD CONSTRAINT caja_monto_inicial_no_negativo CHECK (monto_inicial >= 0)');
        DB::statement('ALTER TABLE caja ADD CONSTRAINT caja_monto_contado_no_negativo CHECK (monto_contado IS NULL OR monto_contado >= 0)');
        DB::statement('ALTER TABLE caja ADD CONSTRAINT caja_version_positiva CHECK (version >= 1)');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_caja_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Las cajas no se eliminan (08.03/RN-009).';
                END IF;

                IF (NEW.sucursal_id, NEW.fecha, NEW.monto_inicial, NEW.abierta_por, NEW.abierta_en)
                   IS DISTINCT FROM
                   (OLD.sucursal_id, OLD.fecha, OLD.monto_inicial, OLD.abierta_por, OLD.abierta_en) THEN
                    RAISE EXCEPTION 'Los datos de apertura de la caja son inmutables.';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_caja_inmutable
            BEFORE UPDATE OR DELETE ON caja
            FOR EACH ROW EXECUTE FUNCTION fn_caja_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_caja_inmutable ON caja');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_caja_inmutable()');
        }

        Schema::dropIfExists('caja');
    }
};
