<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Movimientos inmutables de stock (10.2/RF-005, 10.3/RF-003, RF-009).
     *
     * `cantidad` es firmada: positiva para entradas y negativa para salidas.
     * La tabla queda preparada para ventas y anulaciones de 10.3.
     */
    public function up(): void
    {
        Schema::create('material_stock_movimiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('material_didactico')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->integer('cantidad');
            $table->unsignedInteger('stock_anterior');
            $table->unsignedInteger('stock_nuevo');
            $table->text('motivo')->nullable();
            $table->string('referencia_tipo', 50)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['material_id', 'sucursal_id', 'created_at'], 'material_stock_mov_material_sucursal_idx');
            $table->index(['referencia_tipo', 'referencia_id'], 'material_stock_mov_referencia_idx');
            $table->index('usuario_id');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE material_stock_movimiento ADD CONSTRAINT material_stock_movimiento_tipo_valido CHECK (tipo IN ('inicial','ajuste','venta','anulacion'))");
        DB::statement('ALTER TABLE material_stock_movimiento ADD CONSTRAINT material_stock_movimiento_stock_anterior_no_negativo CHECK (stock_anterior >= 0)');
        DB::statement('ALTER TABLE material_stock_movimiento ADD CONSTRAINT material_stock_movimiento_stock_nuevo_no_negativo CHECK (stock_nuevo >= 0)');
        DB::statement('ALTER TABLE material_stock_movimiento ADD CONSTRAINT material_stock_movimiento_cantidad_no_cero CHECK (cantidad <> 0)');
        DB::statement("ALTER TABLE material_stock_movimiento ADD CONSTRAINT material_stock_movimiento_motivo_ajuste CHECK (tipo <> 'ajuste' OR (motivo IS NOT NULL AND char_length(trim(motivo)) > 0))");
        DB::statement("ALTER TABLE material_stock_movimiento ADD CONSTRAINT material_stock_movimiento_referencia_venta CHECK (tipo NOT IN ('venta','anulacion') OR (referencia_tipo IS NOT NULL AND referencia_id IS NOT NULL))");

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_material_stock_movimiento_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Los movimientos de stock son inmutables.';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_material_stock_movimiento_inmutable
            BEFORE UPDATE OR DELETE ON material_stock_movimiento
            FOR EACH ROW EXECUTE FUNCTION fn_material_stock_movimiento_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_material_stock_movimiento_inmutable ON material_stock_movimiento');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_material_stock_movimiento_inmutable()');
        }

        Schema::dropIfExists('material_stock_movimiento');
    }
};
