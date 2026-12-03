<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;

/**
 * [08.05/RF-001, RF-002, RF-003, RF-004, RF-008, RF-010, RF-011, RF-012,
 * RF-015, RN-001, RN-002, RN-003, RN-006, RN-007, RN-008, RN-010, CU-01,
 * CA-001, CA-002, CA-007, CA-008, CA-010]
 */
final class PlanCuotasCrudTest extends PlanCuotasTestCase
{
    public function test_ca001_creates_a_plan_with_four_quotas(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);

        $response = $this->crearPlan($paquete, [
            ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2027-01-01'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2027-01-15'],
        ])->assertCreated();

        $response
            ->assertJsonPath('data.monto_total', '1000.00')
            ->assertJsonPath('data.monto_pagado', '0.00')
            ->assertJsonPath('data.saldo_pendiente', '1000.00')
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.cuotas_cantidad', 4)
            ->assertJsonPath('data.cuotas_pendientes', 4)
            ->assertJsonPath('data.cuotas.0.numero', 1)
            ->assertJsonPath('data.cuotas.0.monto', '250.00')
            ->assertJsonPath('data.cuotas.0.estado', 'pendiente')
            ->assertJsonPath('data.cuotas.0.estado_efectivo', 'pendiente')
            ->assertJsonPath('data.can.editar', true)
            ->assertJsonPath('data.can.anular', true)
            ->assertJsonPath('data.can.registrar_pago', true);

        $plan = $this->planModelo((int) $response->json('data.id'));
        $this->assertSame(EstadoPlanCuotas::ACTIVO, $plan->estado);
        $this->assertSame('1000.00', (string) $plan->monto_total);
        $this->assertCount(4, $plan->cuotas);
    }

    public function test_ca002_sum_must_match_entity_balance(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);

        $this->crearPlan($paquete, [
            ['monto' => '225.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '225.00', 'fecha_vencimiento' => '2026-12-15'],
            ['monto' => '225.00', 'fecha_vencimiento' => '2027-01-01'],
            ['monto' => '225.00', 'fecha_vencimiento' => '2027-01-15'],
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PLAN_CUOTAS_SUMA_INVALIDA')
            ->assertJsonPath('suma', '900.00')
            ->assertJsonPath('saldo', '1000.00')
            ->assertJsonPath('diferencia', '-100.00');
    }

    public function test_only_one_active_plan_per_entity(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);

        $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-12-01'],
        ])->assertCreated();

        $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-12-01'],
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'PLAN_CUOTAS_YA_EXISTE');
    }

    public function test_ca010_plan_from_another_branch_is_not_revealed(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-12-01'],
        ])->assertCreated()->json('data.id');

        $branchB = $this->branch();
        $paqueteB = $this->paqueteFila(
            array_merge($escenario, ['branch' => $branchB]),
            [
                'monto_esperado' => '1000.00',
                'fecha_inicio' => '2027-01-01',
                'fecha_fin' => '2027-01-31',
            ],
        );

        $this->crearPlan($paqueteB, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2027-02-01'],
        ])
            ->assertStatus(404)
            ->assertJsonPath('code', 'PLAN_CUOTAS_NOT_FOUND');

        $this->getJson('/api/pagos/planes-cuotas?sucursal_id='.$branchB->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/pagos/planes-cuotas/'.$planId)->assertOk();
    }

    public function test_recepcion_can_consult_but_not_create_or_edit(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-12-01'],
        ])->assertCreated()->json('data.id');

        $recepcion = $this->actingAsRole('recepcion');
        $this->withBranch($recepcion, $escenario['branch']);

        $this->getJson('/api/pagos/planes-cuotas/'.$planId)->assertOk();
        $this->getJson('/api/pagos/planes-cuotas')->assertOk();

        $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-12-01'],
        ])->assertForbidden();

        $this->patchJson('/api/pagos/planes-cuotas/'.$planId, [
            'version' => 1,
            'cuotas' => [['monto' => '1000.00', 'fecha_vencimiento' => '2026-12-01']],
        ])->assertForbidden();
    }

    public function test_ca007_edit_without_payments_and_block_with_payments(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
        ])->assertCreated()->json('data.id');

        $version = (int) $this->getJson('/api/pagos/planes-cuotas/'.$planId)->json('data.version');

        $this->patchJson('/api/pagos/planes-cuotas/'.$planId, [
            'version' => $version,
            'cuotas' => [
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
                ['monto' => '500.00', 'fecha_vencimiento' => '2027-01-01'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.cuotas_cantidad', 3)
            ->assertJsonPath('data.saldo_pendiente', '1000.00');

        $cuotas = $this->cuotasDe($planId);
        $plan = $this->planModelo($planId);

        $this->pagar($planId, [
            ['cuota_id' => $cuotas[0]['id'], 'monto' => '250.00'],
        ], '250.00')->assertCreated();

        $version = (int) $this->planModelo($planId)->version;

        $this->patchJson('/api/pagos/planes-cuotas/'.$planId, [
            'version' => $version,
            'cuotas' => [['monto' => '750.00', 'fecha_vencimiento' => '2027-01-15']],
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'PLAN_CUOTAS_CON_PAGOS');
    }

    public function test_ca008_annulling_a_pending_quota_recalculates_the_plan(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2027-01-01'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2027-01-15'],
        ])->assertCreated()->json('data.id');

        $cuotas = $this->cuotasDe($planId);

        $this->anularCuota($planId, $cuotas[0]['id'])
            ->assertOk()
            ->assertJsonPath('data.monto_anulado', '250.00')
            ->assertJsonPath('data.saldo_pendiente', '750.00')
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.cuotas.0.estado', 'anulada');

        $this->assertSame(EstadoCuota::ANULADA, $this->planModelo($planId)->cuotas()->find($cuotas[0]['id'])->estado);

        $this->anularCuota($planId, $cuotas[0]['id'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CUOTA_YA_ANULADA');
    }

    public function test_a_quota_with_payments_cannot_be_annulled_individually(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
        ])->assertCreated()->json('data.id');

        $cuotas = $this->cuotasDe($planId);
        $this->pagar($planId, [['cuota_id' => $cuotas[0]['id'], 'monto' => '100.00']], '100.00')->assertCreated();

        $this->anularCuota($planId, $cuotas[0]['id'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CUOTA_CON_PAGOS');
    }

    public function test_annulling_the_plan_keeps_paid_quotas_and_allows_a_new_plan(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2027-01-01'],
            ['monto' => '250.00', 'fecha_vencimiento' => '2027-01-15'],
        ])->assertCreated()->json('data.id');

        $cuotas = $this->cuotasDe($planId);
        $this->pagar($planId, [['cuota_id' => $cuotas[0]['id'], 'monto' => '250.00']], '250.00')->assertCreated();

        $this->anularPlan($planId)
            ->assertOk()
            ->assertJsonPath('data.estado', 'anulado')
            ->assertJsonPath('data.saldo_pendiente', '0.00')
            ->assertJsonPath('data.monto_pagado', '250.00')
            ->assertJsonPath('data.monto_anulado', '750.00');

        $this->assertSame(EstadoPlanCuotas::ANULADO, $this->planModelo($planId)->estado);

        $this->crearPlan($paquete, [
            ['monto' => '750.00', 'fecha_vencimiento' => '2027-02-01'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.monto_total', '750.00');
    }

    public function test_overdue_quota_is_reported_as_vencida_without_storing_it(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = (int) $this->crearPlan($paquete, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-11-20'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
        ])->assertCreated()->json('data.id');

        $this->getJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertOk()
            ->assertJsonPath('data.cuotas.0.estado', 'pendiente')
            ->assertJsonPath('data.cuotas.0.estado_efectivo', 'vencida')
            ->assertJsonPath('data.cuotas.0.estado_label', 'Vencida')
            ->assertJsonPath('data.cuotas_vencidas', 1);

        $this->assertSame(EstadoCuota::PENDIENTE, $this->planModelo($planId)->cuotas()->first()->estado);
    }
}
