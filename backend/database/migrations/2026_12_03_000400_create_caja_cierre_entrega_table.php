<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Entregas original/reimpresión del acta de cierre (08.03/RF-013).
     */
    public function up(): void
    {
        Schema::create('caja_cierre_entrega', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cierre_id')->constrained('caja_cierre')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('entregado_en')->useCurrent();
            $table->string('ip', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['cierre_id', 'tipo'], 'caja_cierre_entrega_tipo_idx');
        });

        DB::statement("CREATE UNIQUE INDEX caja_cierre_entrega_original_uk ON caja_cierre_entrega (cierre_id) WHERE tipo = 'original'");

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE caja_cierre_entrega ADD CONSTRAINT caja_cierre_entrega_tipo_valido CHECK (tipo IN ('original','reimpresion'))");
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_caja_cierre_entrega_append_only()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Las entregas de actas son append-only.';
            END;
            $$ LANGUAGE plpgsql;
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_caja_cierre_entrega_append_only
            BEFORE UPDATE OR DELETE ON caja_cierre_entrega
            FOR EACH ROW EXECUTE FUNCTION fn_caja_cierre_entrega_append_only();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_caja_cierre_entrega_append_only ON caja_cierre_entrega');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_caja_cierre_entrega_append_only()');
        }

        Schema::dropIfExists('caja_cierre_entrega');
    }
};
