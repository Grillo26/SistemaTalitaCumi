<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Habilita el vínculo pago -> venta de materiales (10.3/RF-004, RF-006).
     *
     * En PostgreSQL se reemplaza el CHECK que bloqueaba las ventas y se suma
     * `venta_material_id` al CHECK de "exactamente una entidad". En SQLite la
     * columna ya existe sin FK ni CHECK; la integridad queda en la aplicación.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE pago DROP CONSTRAINT IF EXISTS pago_venta_material_pendiente');
        DB::statement('ALTER TABLE pago DROP CONSTRAINT IF EXISTS pago_exactamente_una_entidad');
        DB::statement('ALTER TABLE pago ADD CONSTRAINT pago_venta_material_fk FOREIGN KEY (venta_material_id) REFERENCES venta_material(id) ON DELETE RESTRICT');
        DB::statement('CREATE INDEX IF NOT EXISTS pago_venta_material_idx ON pago (venta_material_id)');

        DB::statement(<<<'SQL'
            ALTER TABLE pago ADD CONSTRAINT pago_exactamente_una_entidad CHECK (
                (inscripcion_sala_id IS NOT NULL)::int +
                (paquete_sesiones_id IS NOT NULL)::int +
                (atencion_entrevista_id IS NOT NULL)::int +
                (atencion_diagnostico_id IS NOT NULL)::int +
                (venta_material_id IS NOT NULL)::int = 1
            )
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE pago DROP CONSTRAINT IF EXISTS pago_exactamente_una_entidad');
        DB::statement('ALTER TABLE pago DROP CONSTRAINT IF EXISTS pago_venta_material_fk');
        DB::statement('DROP INDEX IF EXISTS pago_venta_material_idx');

        DB::statement(<<<'SQL'
            ALTER TABLE pago ADD CONSTRAINT pago_exactamente_una_entidad CHECK (
                (inscripcion_sala_id IS NOT NULL)::int +
                (paquete_sesiones_id IS NOT NULL)::int +
                (atencion_entrevista_id IS NOT NULL)::int +
                (atencion_diagnostico_id IS NOT NULL)::int = 1
            )
        SQL);

        DB::statement('ALTER TABLE pago ADD CONSTRAINT pago_venta_material_pendiente CHECK (venta_material_id IS NULL)');
    }
};
