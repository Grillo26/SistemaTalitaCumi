<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial inmutable de precios (10.2/RF-004, RN-002).
     */
    public function up(): void
    {
        Schema::create('material_precio_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('material_didactico')->restrictOnDelete();
            $table->decimal('precio_anterior', 12, 2)->nullable();
            $table->decimal('precio_nuevo', 12, 2);
            $table->date('vigente_desde');
            $table->text('motivo')->nullable();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['material_id', 'vigente_desde']);
            $table->index('created_at');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE material_precio_historial ADD CONSTRAINT material_precio_historial_precio_nuevo_positivo CHECK (precio_nuevo > 0)');
        DB::statement('ALTER TABLE material_precio_historial ADD CONSTRAINT material_precio_historial_precio_anterior_positivo CHECK (precio_anterior IS NULL OR precio_anterior > 0)');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_material_precio_historial_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'El historial de precios es inmutable. Registrá un nuevo precio para corregir.';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_material_precio_historial_inmutable
            BEFORE UPDATE OR DELETE ON material_precio_historial
            FOR EACH ROW EXECUTE FUNCTION fn_material_precio_historial_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_material_precio_historial_inmutable ON material_precio_historial');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_material_precio_historial_inmutable()');
        }

        Schema::dropIfExists('material_precio_historial');
    }
};
