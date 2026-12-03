<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Entregas de comprobantes (08.02/RF-005, RF-006, RN-003).
     *
     * Append-only. Un único `original` por comprobante; cada reimpresión deja
     * una fila. La fila del comprobante no se modifica.
     */
    public function up(): void
    {
        Schema::create('comprobante_entrega', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobante')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('entregado_en')->useCurrent();
            $table->string('ip', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['comprobante_id', 'tipo'], 'comprobante_entrega_tipo_idx');
        });

        DB::statement("CREATE UNIQUE INDEX comprobante_entrega_original_uk ON comprobante_entrega (comprobante_id) WHERE tipo = 'original'");

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("ALTER TABLE comprobante_entrega ADD CONSTRAINT comprobante_entrega_tipo_valido CHECK (tipo IN ('original','reimpresion'))");
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_comprobante_entrega_append_only()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Las entregas de comprobantes son append-only.';
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tg_comprobante_entrega_append_only
            BEFORE UPDATE OR DELETE ON comprobante_entrega
            FOR EACH ROW EXECUTE FUNCTION fn_comprobante_entrega_append_only();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_comprobante_entrega_append_only ON comprobante_entrega');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_comprobante_entrega_append_only()');
        }

        Schema::dropIfExists('comprobante_entrega');
    }
};
