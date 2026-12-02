<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\MotivoAnulacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * Base de pruebas de anulación de pagos (08.04).
 */
abstract class AnulacionTestCase extends CajaTestCase
{
    protected function motivo(string $codigo): int
    {
        return (int) MotivoAnulacion::query()->where('codigo', $codigo)->value('id');
    }

    protected function preview(int $pagoId): TestResponse
    {
        return $this->getJson('/api/pagos/'.$pagoId.'/anulacion');
    }

    protected function anular(
        int $pagoId,
        string $motivoCodigo = 'error_monto',
        ?string $observaciones = null,
        ?string $hash = null,
    ): TestResponse {
        $hash ??= $this->preview($pagoId)->assertOk()->json('data.efecto_hash');

        return $this->postJson('/api/pagos/'.$pagoId.'/anulacion', [
            'motivo_id' => $this->motivo($motivoCodigo),
            'observaciones' => $observaciones,
            'efecto_hash' => $hash,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function pagoApi(array $escenario, int $paqueteId, string $monto, array $overrides = []): int
    {
        $this->usarEntidadesFake();

        return (int) $this->registrar($paqueteId, [$this->efectivo($monto)], $overrides)
            ->assertCreated()
            ->json('data.lineas.0.id');
    }

    protected function crearTriggerFalloBitacora(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION fn_test_fallo_bitacora_pagos() RETURNS trigger AS $$
                BEGIN RAISE EXCEPTION 'bitácora no disponible (prueba)'; END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER tg_test_fallo_bitacora_pagos BEFORE INSERT ON bitacora
                FOR EACH ROW WHEN (NEW.modulo = 'pagos') EXECUTE FUNCTION fn_test_fallo_bitacora_pagos();
            SQL);

            return;
        }

        DB::unprepared("CREATE TRIGGER tg_test_fallo_bitacora_pagos BEFORE INSERT ON bitacora WHEN NEW.modulo = 'pagos' BEGIN SELECT RAISE(ABORT, 'bitacora no disponible (prueba)'); END;");
    }

    protected function quitarTriggerFalloBitacora(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_bitacora_pagos ON bitacora');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_test_fallo_bitacora_pagos()');

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_bitacora_pagos');
    }
}
