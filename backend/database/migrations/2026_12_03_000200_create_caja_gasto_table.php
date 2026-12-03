<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gastos menores de una caja (08.03/RF-005, RN-004).
     */
    public function up(): void
    {
        Schema::create('caja_gasto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_id')->constrained('caja')->restrictOnDelete();
            $table->string('motivo', 200);
            $table->string('motivo_codigo', 30)->nullable();
            $table->decimal('monto', 12, 2);
            $table->string('comprobante', 255)->nullable();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('estado', 20)->default('vigente');
            $table->timestampTz('anulado_en')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_anulacion')->nullable();
            $table->string('clave_idempotencia', 64)->nullable();
            $table->char('hash_solicitud', 64)->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement("CREATE UNIQUE INDEX caja_gasto_idempotencia_uk ON caja_gasto (caja_id, usuario_id, clave_idempotencia) WHERE clave_idempotencia IS NOT NULL");

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE caja_gasto ADD CONSTRAINT caja_gasto_motivo_fk FOREIGN KEY (motivo_codigo) REFERENCES caja_gasto_motivo(codigo) ON DELETE RESTRICT");
        DB::statement("ALTER TABLE caja_gasto ADD CONSTRAINT caja_gasto_estado_valido CHECK (estado IN ('vigente','anulado'))");
        DB::statement('ALTER TABLE caja_gasto ADD CONSTRAINT caja_gasto_monto_positivo CHECK (monto > 0)');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_caja_gasto_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Los gastos de caja no se eliminan: se anulan con motivo.';
                END IF;

                IF (NEW.caja_id, NEW.motivo, NEW.motivo_codigo, NEW.monto, NEW.comprobante,
                    NEW.usuario_id, NEW.clave_idempotencia, NEW.hash_solicitud)
                   IS DISTINCT FROM
                   (OLD.caja_id, OLD.motivo, OLD.motivo_codigo, OLD.monto, OLD.comprobante,
                    OLD.usuario_id, OLD.clave_idempotencia, OLD.hash_solicitud) THEN
                    RAISE EXCEPTION 'Los gastos de caja son inmutables: solo pueden anularse con motivo.';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_caja_gasto_inmutable
            BEFORE UPDATE OR DELETE ON caja_gasto
            FOR EACH ROW EXECUTE FUNCTION fn_caja_gasto_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_caja_gasto_inmutable ON caja_gasto');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_caja_gasto_inmutable()');
        }

        Schema::dropIfExists('caja_gasto');
    }
};
