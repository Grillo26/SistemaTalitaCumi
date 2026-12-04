<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Inventario general por sucursal (10.1/RF-001, RF-003, RF-006).
     *
     * Solo conserva el conteo vigente; el histórico vive en
     * `inventario_conteo`. El nombre es único por sucursal entre artículos
     * no dados de baja, para permitir reutilizarlo después de una baja.
     */
    public function up(): void
    {
        Schema::create('inventario_general', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursal')->restrictOnDelete();
            $table->foreignId('categoria_id')->constrained('inventario_categoria')->restrictOnDelete();
            $table->string('nombre', 200);
            $table->text('descripcion')->nullable();
            $table->string('unidad', 20)->default('unidad')->nullable();
            $table->unsignedInteger('cantidad')->default(0);
            $table->string('estado', 20)->default('bueno');
            $table->date('ultimo_conteo')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->index(['sucursal_id', 'estado']);
            $table->index(['sucursal_id', 'categoria_id']);
            $table->index('categoria_id');
            $table->index('ultimo_conteo');
        });

        DB::statement(
            'CREATE UNIQUE INDEX inventario_general_sucursal_nombre_uk '
            .'ON inventario_general (sucursal_id, (lower(trim(nombre)))) '
            ."WHERE estado <> 'de_baja'",
        );

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE inventario_general ADD CONSTRAINT inventario_general_cantidad_no_negativa CHECK (cantidad >= 0)');
        DB::statement("ALTER TABLE inventario_general ADD CONSTRAINT inventario_general_estado_valido CHECK (estado IN ('bueno','regular','danado','de_baja'))");

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_inventario_general_no_delete()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Los artículos de inventario no se eliminan: se dan de baja con motivo (RN-005).';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER tg_inventario_general_no_delete
            BEFORE DELETE ON inventario_general
            FOR EACH ROW EXECUTE FUNCTION fn_inventario_general_no_delete();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_inventario_general_no_delete ON inventario_general');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_inventario_general_no_delete()');
        }

        Schema::dropIfExists('inventario_general');
    }
};
