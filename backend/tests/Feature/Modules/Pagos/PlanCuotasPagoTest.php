<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * [08.05/RF-005, RF-006, RF-007, RF-014, RN-004, CU-02, FA-01, CA-003,
 * CA-004, CA-009, RT-001, RT-004]
 */
final class PlanCuotasPagoTest extends PlanCuotasTestCase
{
    public function test_ca003_full_quota_payment_marks_it_paid_and_updates_the_plan(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $response = $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00')->assertCreated()
            ->assertJsonPath('data.plan.saldo_pendiente', '500.00')
            ->assertJsonPath('data.plan.cuotas.0.estado', 'pagada')
            ->assertJsonPath('data.plan.cuotas.0.estado_efectivo', 'pagada')
            ->assertJsonPath('data.plan.cuotas.1.estado', 'pendiente')
            ->assertJsonPath('data.plan.imputaciones_historicas', true)
            ->assertJsonPath('data.plan.can.editar', false)
            ->assertJsonPath('data.replay', false);

        $pagoId = (int) $response->json('data.pago.id');
        $this->assertGreaterThan(0, $pagoId);

        $this->assertSame(1, DB::table('cuota_pago')->where('pago_id', $pagoId)->count());
        $this->assertSame(1, Comprobante::query()->where('tipo', 'pago')->where('pago_id', $pagoId)->count());

        $auditoria = DB::table('bitacora')
            ->where('modulo', 'pagos')
            ->where('entidad', 'cuota')
            ->where('accion', 'IMPUTAR')
            ->where('entidad_id', $cuotas[0]['id'])
            ->first();
        $this->assertNotNull($auditoria);
        $this->assertFalse((bool) $auditoria->critico);

        $this->assertSame(EstadoPlanCuotas::ACTIVO, $this->planModelo($planId)->estado);
    }

    public function test_ca004_partial_payment_leaves_quota_parcial(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '100.00'],
        ], '100.00')->assertCreated()
            ->assertJsonPath('data.plan.cuotas.0.estado', 'parcial')
            ->assertJsonPath('data.plan.cuotas.0.monto_pagado', '100.00')
            ->assertJsonPath('data.plan.cuotas.0.saldo', '400.00')
            ->assertJsonPath('data.plan.saldo_pendiente', '900.00');
    }

    public function test_family_can_pay_the_whole_plan_with_one_payment(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
            ['cuota_id' => $cuotas[1]['id'], 'monto' => '500.00'],
        ], '1000.00')->assertCreated()
            ->assertJsonPath('data.plan.saldo_pendiente', '0.00')
            ->assertJsonPath('data.plan.estado', 'completado')
            ->assertJsonPath('data.plan.cuotas.0.estado', 'pagada')
            ->assertJsonPath('data.plan.cuotas.1.estado', 'pagada');
    }

    public function test_payment_cannot_exceed_a_quota_or_mismatch_the_sum(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '600.00'],
        ], '600.00')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CUOTA_MONTO_EXCEDIDO')
            ->assertJsonPath('disponible', '500.00');

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '400.00'],
        ], '500.00')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CUOTA_PAGO_SUMA_INVALIDA')
            ->assertJsonPath('suma', '400.00');

        $this->assertSame(0, Pago::query()->count());
    }

    public function test_an_annulled_quota_cannot_receive_a_payment(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->anularCuota($planId, $cuotas[0]['id'])->assertOk();

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00')
            ->assertStatus(409)
            ->assertJsonPath('code', 'CUOTA_YA_ANULADA');
    }

    public function test_payment_is_idempotent_and_conflicts_with_other_imputations(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);
        $clave = (string) Str::uuid();

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00', ['clave_idempotencia' => $clave])->assertCreated();

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00', ['clave_idempotencia' => $clave])
            ->assertOk()
            ->assertJsonPath('data.replay', true);

        $this->assertSame(1, DB::table('pago')->count());
        $this->assertSame(1, DB::table('cuota_pago')->count());

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[1]['id'], 'monto' => '500.00'],
        ], '500.00', ['clave_idempotencia' => $clave])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CUOTA_PAGO_IDEMPOTENCIA_CONFLICTO');
    }

    public function test_ca009_closed_cash_blocks_plan_payment_without_touching_the_plan(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->abrirCaja($escenario, '0.00')->assertCreated();
        $this->cerrarCaja($escenario, '0.00')->assertCreated();

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00')
            ->assertStatus(409)
            ->assertJsonPath('code', 'CASH_CLOSED');

        $this->assertSame(0, DB::table('cuota_pago')->count());
        $this->getJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertOk()
            ->assertJsonPath('data.saldo_pendiente', '1000.00');
    }

    public function test_annulling_the_payment_reverts_quota_and_plan(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $pagoId = (int) $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00')->assertCreated()->json('data.pago.id');

        $this->anularPago($pagoId)->assertCreated();

        $this->getJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertOk()
            ->assertJsonPath('data.saldo_pendiente', '1000.00')
            ->assertJsonPath('data.monto_pagado', '0.00')
            ->assertJsonPath('data.cuotas.0.estado', 'pendiente')
            ->assertJsonPath('data.cuotas.0.monto_pagado', '0.00');

        $imputacion = DB::table('cuota_pago')->where('pago_id', $pagoId)->first();
        $this->assertSame('anulado', $imputacion->estado);

        $reversa = DB::table('bitacora')
            ->where('modulo', 'pagos')
            ->where('entidad', 'cuota')
            ->where('accion', 'REVERSAR')
            ->first();
        $this->assertNotNull($reversa);
        $this->assertTrue((bool) $reversa->critico);
    }

    public function test_plan_with_annulled_payment_history_cannot_be_edited(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $pagoId = (int) $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '100.00'],
        ], '100.00')->assertCreated()->json('data.pago.id');

        $this->anularPago($pagoId)->assertCreated();

        $plan = $this->getJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertOk()
            ->assertJsonPath('data.monto_pagado', '0.00')
            ->assertJsonPath('data.imputaciones_historicas', true)
            ->assertJsonPath('data.can.editar', false);

        $this->patchJson('/api/pagos/planes-cuotas/'.$planId, [
            'version' => $plan->json('data.version'),
            'cuotas' => [
                ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
                ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
            ],
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'PLAN_CUOTAS_CON_PAGOS');

        $this->getJson('/api/pagos/planes-cuotas')
            ->assertOk()
            ->assertJsonPath('data.0.imputaciones_historicas', true)
            ->assertJsonPath('data.0.can.editar', false);
    }

    public function test_imputation_audit_is_fail_closed(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->crearTriggerFalloBitacoraCuota();

        try {
            $this->pagar($planId, [
                ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
            ], '500.00')
                ->assertStatus(503)
                ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');
        } finally {
            $this->quitarTriggerFalloBitacoraCuota();
        }

        $this->assertSame(0, Pago::query()->count());
        $this->assertSame(0, DB::table('cuota_pago')->count());
        $this->getJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertOk()
            ->assertJsonPath('data.saldo_pendiente', '1000.00');
    }

    public function test_recepcion_can_register_a_plan_payment(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $recepcion = $this->actingAsRole('recepcion');
        $this->withBranch($recepcion, $escenario['branch']);

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00')->assertCreated();
    }

    public function test_qr_payment_requires_reference_and_imputes_the_quota(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotas = $this->cuotasDe($planId);

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00', ['medio_pago' => 'qr'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PAGO_LINEAS_INVALIDAS');

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '500.00'],
        ], '500.00', ['medio_pago' => 'qr', 'referencia' => 'QR-PLAN-1'])
            ->assertCreated()
            ->assertJsonPath('data.plan.cuotas.0.estado', 'pagada');
    }

    public function test_payment_cannot_impute_a_quota_from_another_plan(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paqueteA = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planA = $this->crearPlanDosCuotas($paqueteA);

        $paqueteB = $this->paqueteFila(
            $escenario,
            [
                'monto_esperado' => '1000.00',
                'fecha_inicio' => '2027-01-01',
                'fecha_fin' => '2027-01-31',
            ],
        );
        $planB = $this->crearPlanDosCuotas($paqueteB);
        $cuotasB = $this->cuotasDe($planB);

        $this->pagar($planA, [
            ['cuota_id' => $cuotasB[0]['id'], 'monto' => '500.00'],
        ], '500.00')
            ->assertStatus(404)
            ->assertJsonPath('code', 'CUOTA_NOT_FOUND');

        $this->assertSame(0, Pago::query()->count());
    }

    private function crearPlanDosCuotas(int $paqueteId): int
    {
        return (int) $this->crearPlan($paqueteId, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
        ])->assertCreated()->json('data.id');
    }
}
