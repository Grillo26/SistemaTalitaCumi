<?php

namespace Tests\Feature\Modules\Pagos;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * [08.05/RF-001, RF-004, RF-006, RN-006, RNF-005] Restricciones PostgreSQL
 * de planes, cuotas e imputaciones.
 */
final class PlanCuotasConstraintTest extends PlanCuotasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Las restricciones de PostgreSQL se prueban en pgsql.');
        }
    }

    public function test_only_one_active_plan_per_entity_is_enforced_by_the_database(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlanDosCuotas($paquete);

        $plan = (array) DB::table('plan_cuotas')->first();
        unset($plan['id'], $plan['created_at'], $plan['updated_at']);

        $this->assertQueryFails(static function () use ($plan): void {
            $plan['created_at'] = now();
            $plan['updated_at'] = now();
            DB::table('plan_cuotas')->insert($plan);
        }, 'plan_cuotas_activo_uk');

        $this->anularPlan((int) DB::table('plan_cuotas')->value('id'))->assertOk();

        $plan['created_at'] = now();
        $plan['updated_at'] = now();
        DB::table('plan_cuotas')->insert($plan);

        $this->assertSame(2, DB::table('plan_cuotas')->count());
    }

    public function test_plan_and_quota_checks_reject_invalid_states_and_amounts(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotaId = (int) DB::table('cuota')->where('plan_cuotas_id', $planId)->value('id');

        $plan = (array) DB::table('plan_cuotas')->where('id', $planId)->first();
        unset($plan['id'], $plan['created_at'], $plan['updated_at']);

        $this->assertQueryFails(static function () use ($plan): void {
            $plan['tipo_entidad'] = 'otra_cosa';
            $plan['created_at'] = now();
            $plan['updated_at'] = now();
            DB::table('plan_cuotas')->insert($plan);
        }, 'plan_cuotas_tipo_entidad_valido');

        $this->assertQueryFails(static function () use ($plan): void {
            $plan['estado'] = 'anulado';
            $plan['monto_total'] = '0.00';
            $plan['created_at'] = now();
            $plan['updated_at'] = now();
            DB::table('plan_cuotas')->insert($plan);
        }, 'plan_cuotas_monto_total_positivo');

        $this->assertQueryFails(static function () use ($planId): void {
            DB::table('plan_cuotas')->where('id', $planId)->update(['estado' => 'inventado']);
        }, 'plan_cuotas_estado_valido');

        $this->assertQueryFails(static function () use ($cuotaId): void {
            DB::table('cuota')->where('id', $cuotaId)->update(['estado' => 'inventado']);
        }, 'cuota_estado_valido');

        $this->assertQueryFails(static function () use ($cuotaId): void {
            DB::table('cuota')->where('id', $cuotaId)->update(['monto_pagado' => '600.00']);
        }, 'cuota_monto_pagado_no_excede');

        $this->assertQueryFails(static function () use ($cuotaId): void {
            DB::table('cuota')->where('id', $cuotaId)->update(['monto_pagado' => '-1.00']);
        }, 'cuota_monto_pagado_no_negativo');
    }

    public function test_children_cannot_be_deleted_with_foreign_keys_and_payment_allocation_is_unique(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotaId = (int) DB::table('cuota')->where('plan_cuotas_id', $planId)->value('id');

        $pagoId = (int) $this->pagar($planId, [
            ['cuota_id' => $cuotaId, 'monto' => '100.00'],
        ], '100.00')->assertCreated()->json('data.pago.id');

        $imputacion = (array) DB::table('cuota_pago')->where('pago_id', $pagoId)->first();
        unset($imputacion['id'], $imputacion['created_at'], $imputacion['updated_at']);

        $this->assertQueryFails(static function () use ($imputacion): void {
            $imputacion['created_at'] = now();
            $imputacion['updated_at'] = now();
            DB::table('cuota_pago')->insert($imputacion);
        }, 'cuota_pago_cuota_pago_uk');

        $this->assertQueryFails(static function () use ($cuotaId): void {
            DB::table('cuota')->where('id', $cuotaId)->delete();
        }, 'foreign key');

        $this->assertQueryFails(static function () use ($planId): void {
            DB::table('plan_cuotas')->where('id', $planId)->delete();
        }, 'foreign key');
    }

    private function crearPlanDosCuotas(int $paqueteId): int
    {
        return (int) $this->crearPlan($paqueteId, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
        ])->assertCreated()->json('data.id');
    }

    private function assertQueryFails(callable $callback, string $mensaje): void
    {
        DB::beginTransaction();

        try {
            $callback();
            $this->fail('La operación debió ser rechazada por la base de datos.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString($mensaje, $exception->getMessage());
        } finally {
            DB::rollBack();
        }
    }
}
