<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo global de materiales didácticos (10.2/RF-001, RF-003, RF-006).
     *
     * El precio y el stock mínimo son globales. El stock real vive por
     * sucursal en `material_stock_sucursal`.
     */
    public function up(): void
    {
        Schema::create('material_didactico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('material_categoria')->restrictOnDelete();
            $table->string('nombre', 200);
            $table->text('descripcion')->nullable();
            $table->decimal('precio', 12, 2);
            $table->unsignedInteger('stock_minimo')->default(0);
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->index('categoria_id');
            $table->index('activo');
            $table->index('nombre');
        });

        DB::statement(
            'CREATE UNIQUE INDEX material_didactico_nombre_normalizado_uk '
            .'ON material_didactico ((lower(trim(nombre))))',
        );

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE material_didactico ADD CONSTRAINT material_didactico_precio_positivo CHECK (precio > 0)');
        DB::statement('ALTER TABLE material_didactico ADD CONSTRAINT material_didactico_stock_minimo_no_negativo CHECK (stock_minimo >= 0)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_material_didactico_no_delete()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Los materiales didácticos no se eliminan: se inactivan (RN-006).';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_material_didactico_no_delete
            BEFORE DELETE ON material_didactico
            FOR EACH ROW EXECUTE FUNCTION fn_material_didactico_no_delete();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_material_didactico_no_delete ON material_didactico');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_material_didactico_no_delete()');
        }

        Schema::dropIfExists('material_didactico');
    }
};
