<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comprobante de pago / anulación (08.02).
     *
     * Documento inmutable: guarda el snapshot de lo que se imprime. No guarda
     * PDFs; el PDF se genera bajo demanda. Las entregas (original/reimpresión)
     * viven en `comprobante_entrega`.
     */
    public function up(): void
    {
        Schema::create('comprobante', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->default('pago');
            $table->foreignId('pago_id')->constrained('pago')->restrictOnDelete();
            $table->foreignId('comprobante_origen_id')->nullable()->constrained('comprobante')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->foreignId('paciente_id')->constrained('paciente')->restrictOnDelete();
            $table->string('numero_correlativo', 30);
            $table->string('numero_visible', 80);
            $table->timestampTz('fecha_emision')->useCurrent();
            $table->foreignId('usuario_emision_id')->constrained('users')->restrictOnDelete();
            $table->jsonb('contenido');
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['tipo', 'pago_id'], 'comprobante_tipo_pago_uk');
            $table->unique(['sucursal_id', 'tipo', 'numero_correlativo'], 'comprobante_sucursal_tipo_numero_uk');
            $table->index(['sucursal_id', 'fecha_emision'], 'comprobante_sucursal_fecha_idx');
            $table->index(['paciente_id', 'fecha_emision'], 'comprobante_paciente_fecha_idx');
            $table->index('numero_visible', 'comprobante_numero_visible_idx');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE comprobante ADD CONSTRAINT comprobante_tipo_valido CHECK (tipo IN ('pago','anulacion'))");
        DB::statement("ALTER TABLE comprobante ADD CONSTRAINT comprobante_anulacion_origen CHECK (tipo <> 'anulacion' OR comprobante_origen_id IS NOT NULL)");
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_comprobante_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Los comprobantes son inmutables: no se editan ni se eliminan (08.02/RN-006).';
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_comprobante_inmutable
            BEFORE UPDATE OR DELETE ON comprobante
            FOR EACH ROW EXECUTE FUNCTION fn_comprobante_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_comprobante_inmutable ON comprobante');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_comprobante_inmutable()');
        }

        Schema::dropIfExists('comprobante');
    }
};
