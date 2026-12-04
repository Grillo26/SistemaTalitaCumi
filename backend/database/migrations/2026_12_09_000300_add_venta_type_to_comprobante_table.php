<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Agrega el tipo `venta` al comprobante de 8.2 (10.3/RF-005).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE comprobante DROP CONSTRAINT IF EXISTS comprobante_tipo_valido');
        DB::statement("ALTER TABLE comprobante ADD CONSTRAINT comprobante_tipo_valido CHECK (tipo IN ('pago','venta','anulacion'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE comprobante DROP CONSTRAINT IF EXISTS comprobante_tipo_valido');
        DB::statement("ALTER TABLE comprobante ADD CONSTRAINT comprobante_tipo_valido CHECK (tipo IN ('pago','anulacion'))");
    }
};
