<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cierres versionados e inmutables de caja (08.03/RF-009, RF-011, RN-009).
     */
    public function up(): void
    {
        Schema::create('caja_cierre', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_id')->constrained('caja')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->foreignId('reemplaza_a_id')->nullable()->constrained('caja_cierre')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->date('fecha');
            $table->decimal('monto_inicial', 12, 2);
            $table->decimal('efectivo_bruto', 12, 2);
            $table->decimal('qr_bruto', 12, 2);
            $table->decimal('efectivo_anulado', 12, 2);
            $table->decimal('qr_anulado', 12, 2);
            $table->decimal('gastos_total', 12, 2);
            $table->decimal('esperado_efectivo', 12, 2);
            $table->decimal('monto_contado', 12, 2);
            $table->decimal('diferencia', 12, 2);
            $table->text('observaciones')->nullable();
            $table->jsonb('contenido');
            $table->foreignId('cerrado_por')->constrained('users')->restrictOnDelete();
            $table->timestampTz('cerrado_en');
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['caja_id', 'version'], 'caja_cierre_caja_version_uk');
            $table->unique('reemplaza_a_id', 'caja_cierre_reemplaza_uk');
            $table->index(['sucursal_id', 'fecha'], 'caja_cierre_sucursal_fecha_idx');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE caja_cierre ADD CONSTRAINT caja_cierre_version_positiva CHECK (version >= 1)');
        DB::statement('ALTER TABLE caja_cierre ADD CONSTRAINT caja_cierre_totales_no_negativos CHECK (monto_inicial >= 0 AND efectivo_bruto >= 0 AND qr_bruto >= 0 AND efectivo_anulado >= 0 AND qr_anulado >= 0 AND gastos_total >= 0 AND monto_contado >= 0)');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_caja_cierre_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Los cierres de caja son inmutables: no se editan ni se eliminan.';
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_caja_cierre_inmutable
            BEFORE UPDATE OR DELETE ON caja_cierre
            FOR EACH ROW EXECUTE FUNCTION fn_caja_cierre_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_caja_cierre_inmutable ON caja_cierre');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_caja_cierre_inmutable()');
        }

        Schema::dropIfExists('caja_cierre');
    }
};
