<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial de conteos del inventario general (10.1/RF-004, RF-005).
     *
     * Cada fila es inmutable. Una baja genera una fila con estado `de_baja`
     * y el motivo obligatorio. Nunca se actualiza ni se elimina.
     */
    public function up(): void
    {
        Schema::create('inventario_conteo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('articulo_id')->constrained('inventario_general')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->string('estado', 20);
            $table->date('fecha');
            $table->text('observaciones')->nullable();
            $table->text('motivo')->nullable();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['articulo_id', 'fecha']);
            $table->index('usuario_id');
            $table->index('estado');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE inventario_conteo ADD CONSTRAINT inventario_conteo_cantidad_no_negativa CHECK (cantidad >= 0)');
        DB::statement("ALTER TABLE inventario_conteo ADD CONSTRAINT inventario_conteo_estado_valido CHECK (estado IN ('bueno','regular','danado','de_baja'))");
        DB::statement("ALTER TABLE inventario_conteo ADD CONSTRAINT inventario_conteo_motivo_baja CHECK (estado <> 'de_baja' OR (motivo IS NOT NULL AND char_length(trim(motivo)) > 0))");

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_inventario_conteo_inmutable()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'El historial de conteos es inmutable. Registrá un nuevo conteo para corregir.';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_inventario_conteo_inmutable
            BEFORE UPDATE OR DELETE ON inventario_conteo
            FOR EACH ROW EXECUTE FUNCTION fn_inventario_conteo_inmutable();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_inventario_conteo_inmutable ON inventario_conteo');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_inventario_conteo_inmutable()');
        }

        Schema::dropIfExists('inventario_conteo');
    }
};
