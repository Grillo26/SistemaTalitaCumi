<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Atenciones del panel 09.2 — Alertas de próximo pago.
     *
     * Las alertas activas se calculan en vivo; esta tabla solo conserva el
     * marcado como atendida y su eventual reversión. No se elimina.
     */
    public function up(): void
    {
        Schema::create('alerta_proximo_pago_atencion', function (Blueprint $table) {
            $table->id();
            $table->char('clave', 64)->unique();
            $table->string('tipo_alerta', 20);
            $table->string('referencia_tipo', 30);
            $table->unsignedBigInteger('referencia_id');
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->foreignId('paciente_id')->constrained('paciente')->restrictOnDelete();
            $table->foreignId('tutor_id')->constrained('tutor')->restrictOnDelete();
            $table->date('fecha_referencia');
            $table->string('estado_snapshot', 20);
            $table->decimal('saldo_snapshot', 12, 2)->nullable();
            $table->timestampTz('atendida_en');
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->text('observacion')->nullable();
            $table->timestampTz('revertida_en')->nullable();
            $table->foreignId('revertida_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motivo_reversion')->nullable();
            $table->timestampsTz();

            $table->index(['sucursal_id', 'atendida_en'], 'alerta_atencion_sucursal_fecha_idx');
            $table->index(['paciente_id', 'atendida_en'], 'alerta_atencion_paciente_fecha_idx');
            $table->index(['referencia_tipo', 'referencia_id'], 'alerta_atencion_referencia_idx');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE alerta_proximo_pago_atencion ADD CONSTRAINT alerta_atencion_tipo_valido CHECK (tipo_alerta IN ('entidad','cuota'))");
        DB::statement("ALTER TABLE alerta_proximo_pago_atencion ADD CONSTRAINT alerta_atencion_referencia_valida CHECK (referencia_tipo IN ('inscripcion_sala','paquete_sesiones','cuota'))");
        DB::statement("ALTER TABLE alerta_proximo_pago_atencion ADD CONSTRAINT alerta_atencion_estado_valido CHECK (estado_snapshot IN ('por_vencer','vencida','saldo_pendiente'))");
        DB::statement(<<<'SQL'
            ALTER TABLE alerta_proximo_pago_atencion
            ADD CONSTRAINT alerta_atencion_referencia_coherente CHECK (
                (tipo_alerta = 'entidad' AND referencia_tipo IN ('inscripcion_sala','paquete_sesiones'))
                OR (tipo_alerta = 'cuota' AND referencia_tipo = 'cuota')
            )
        SQL);
        DB::statement('ALTER TABLE alerta_proximo_pago_atencion ADD CONSTRAINT alerta_atencion_saldo_no_negativo CHECK (saldo_snapshot IS NULL OR saldo_snapshot >= 0)');
        DB::statement(<<<'SQL'
            ALTER TABLE alerta_proximo_pago_atencion
            ADD CONSTRAINT alerta_atencion_reversion_coherente CHECK (
                (revertida_en IS NULL AND revertida_por IS NULL AND motivo_reversion IS NULL)
                OR (revertida_en IS NOT NULL AND revertida_por IS NOT NULL AND motivo_reversion IS NOT NULL)
            )
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_alerta_atencion_no_delete()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Las atenciones de alertas no se eliminan; se revierten con motivo (09.2/RN-009).';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_alerta_atencion_no_delete
            BEFORE DELETE ON alerta_proximo_pago_atencion
            FOR EACH ROW EXECUTE FUNCTION fn_alerta_atencion_no_delete();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_alerta_atencion_no_delete ON alerta_proximo_pago_atencion');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_alerta_atencion_no_delete()');
        }

        Schema::dropIfExists('alerta_proximo_pago_atencion');
    }
};
