<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Pagos\Models\PlanCuota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Base de pruebas de planes de cuotas (08.05).
 */
abstract class PlanCuotasTestCase extends CajaTestCase
{
    /**
     * @param  list<array{monto: string, fecha_vencimiento: string}>  $cuotas
     * @param  array<string, mixed>  $overrides
     */
    protected function crearPlan(int $paqueteId, array $cuotas, array $overrides = []): TestResponse
    {
        $this->usarEntidadesFake();

        return $this->postJson('/api/pagos/planes-cuotas', array_merge([
            'tipo_entidad' => 'paquete_sesiones',
            'entidad_id' => $paqueteId,
            'cuotas' => $cuotas,
        ], $overrides));
    }

    /**
     * @param  list<array{cuota_id: int, monto: string}>  $imputaciones
     * @param  array<string, mixed>  $overrides
     */
    protected function pagar(int $planId, array $imputaciones, string $monto, array $overrides = []): TestResponse
    {
        return $this->postJson('/api/pagos/planes-cuotas/'.$planId.'/pagos', array_merge([
            'clave_idempotencia' => (string) Str::uuid(),
            'medio_pago' => 'efectivo',
            'monto' => $monto,
            'imputaciones' => $imputaciones,
        ], $overrides));
    }

    protected function anularCuota(int $planId, int $cuotaId, string $motivo = 'Cuota mal definida'): TestResponse
    {
        $plan = $this->getJson('/api/pagos/planes-cuotas/'.$planId)->assertOk()->json('data');

        return $this->postJson('/api/pagos/planes-cuotas/'.$planId.'/cuotas/'.$cuotaId.'/anular', [
            'motivo' => $motivo,
            'version' => $plan['version'],
        ]);
    }

    protected function anularPlan(int $planId, string $motivo = 'Refinanciación'): TestResponse
    {
        $plan = $this->getJson('/api/pagos/planes-cuotas/'.$planId)->assertOk()->json('data');

        return $this->postJson('/api/pagos/planes-cuotas/'.$planId.'/anular', [
            'motivo' => $motivo,
            'version' => $plan['version'],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function cuotasDe(int $planId): array
    {
        return $this->getJson('/api/pagos/planes-cuotas/'.$planId)->assertOk()->json('data.cuotas');
    }

    protected function planModelo(int $planId): PlanCuota
    {
        return PlanCuota::query()->findOrFail($planId);
    }

    protected function anularPago(int $pagoId): TestResponse
    {
        $hash = $this->getJson('/api/pagos/'.$pagoId.'/anulacion')
            ->assertOk()
            ->json('data.efecto_hash');

        $motivoId = (int) MotivoAnulacion::query()->where('codigo', 'error_monto')->value('id');

        return $this->postJson('/api/pagos/'.$pagoId.'/anulacion', [
            'motivo_id' => $motivoId,
            'efecto_hash' => $hash,
        ]);
    }

    protected function crearTriggerFalloBitacoraCuota(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION fn_test_fallo_bitacora_cuota() RETURNS trigger AS $$
                BEGIN RAISE EXCEPTION 'bitácora de cuota no disponible (prueba)'; END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER tg_test_fallo_bitacora_cuota BEFORE INSERT ON bitacora
                FOR EACH ROW WHEN (NEW.entidad = 'cuota') EXECUTE FUNCTION fn_test_fallo_bitacora_cuota();
            SQL);

            return;
        }

        DB::unprepared("CREATE TRIGGER tg_test_fallo_bitacora_cuota BEFORE INSERT ON bitacora WHEN NEW.entidad = 'cuota' BEGIN SELECT RAISE(ABORT, 'bitacora de cuota no disponible (prueba)'); END;");
    }

    protected function quitarTriggerFalloBitacoraCuota(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_bitacora_cuota ON bitacora');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_test_fallo_bitacora_cuota()');

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_bitacora_cuota');
    }
}
