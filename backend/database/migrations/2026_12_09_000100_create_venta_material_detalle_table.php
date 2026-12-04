<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Detalle inmutable de la venta (10.3/RF-001, RF-008).
     */
    public function up(): void
    {
        Schema::create('venta_material_detalle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_material_id')->constrained('venta_material')->restrictOnDelete();
            $table->foreignId('material_id')->constrained('material_didactico')->restrictOnDelete();
            $table->string('nombre_snapshot', 200);
            $table->decimal('precio_unitario', 12, 2);
            $table->unsignedInteger('cantidad');
            $table->decimal('subtotal', 12, 2);
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['venta_material_id', 'material_id'], 'venta_material_detalle_uk');
            $table->index('material_id');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE venta_material_detalle ADD CONSTRAINT venta_material_detalle_precio_positivo CHECK (precio_unitario > 0)');
        DB::statement('ALTER TABLE venta_material_detalle ADD CONSTRAINT venta_material_detalle_cantidad_positiva CHECK (cantidad > 0)');
        DB::statement('ALTER TABLE venta_material_detalle ADD CONSTRAINT venta_material_detalle_subtotal_positivo CHECK (subtotal > 0)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_venta_material_detalle_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'El detalle de una venta es inmutable.';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_venta_material_detalle_inmutable
            BEFORE UPDATE OR DELETE ON venta_material_detalle
            FOR EACH ROW EXECUTE FUNCTION fn_venta_material_detalle_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_venta_material_detalle_inmutable ON venta_material_detalle');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_venta_material_detalle_inmutable()');
        }

        Schema::dropIfExists('venta_material_detalle');
    }
};
