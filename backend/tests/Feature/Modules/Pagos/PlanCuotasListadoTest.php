<?php

namespace Tests\Feature\Modules\Pagos;

use Illuminate\Support\Facades\DB;

/**
 * [08.05/RF-013, RF-015, RNF-009, RNF-010, CA-010]
 */
final class PlanCuotasListadoTest extends PlanCuotasTestCase
{
    public function test_listing_is_scoped_and_filtering_another_branch_returns_empty(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);

        $otra = $this->branch();

        $this->getJson('/api/pagos/planes-cuotas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $planId)
            ->assertJsonPath('data.0.monto_total', '1000.00')
            ->assertJsonPath('data.0.cuotas_cantidad', 2)
            ->assertJsonPath('resumen.cantidad', 1)
            ->assertJsonPath('resumen.monto_total', '1000.00')
            ->assertJsonPath('resumen.saldo_pendiente', '1000.00')
            ->assertJsonPath('can.create', true)
            ->assertJsonPath('can.export', true);

        $this->getJson('/api/pagos/planes-cuotas?sucursal_id='.$otra->id)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('resumen.cantidad', 0);
    }

    public function test_pagination_sort_and_filters_are_bounded_by_whitelist(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlanDosCuotas($paquete);

        $this->getJson('/api/pagos/planes-cuotas?per_page=51')->assertStatus(422);
        $this->getJson('/api/pagos/planes-cuotas?sort=monto;drop')->assertStatus(422);
        $this->getJson('/api/pagos/planes-cuotas?sort=saldo_pendiente&direction=asc&per_page=50')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/pagos/planes-cuotas?estado=inventado')->assertStatus(422);
        $this->getJson('/api/pagos/planes-cuotas?tipo_entidad=otra')->assertStatus(422);
    }

    public function test_filters_by_patient_status_entity_and_summary_follow_the_filter(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paqueteA = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planA = $this->crearPlanDosCuotas($paqueteA);

        $paqueteB = $this->paqueteFila($escenario, [
            'monto_esperado' => '500.00',
            'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2027-01-31',
        ]);
        $planB = (int) $this->crearPlan($paqueteB, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2027-02-01'],
        ])->assertCreated()->json('data.id');

        $this->getJson('/api/pagos/planes-cuotas?paciente_id='.$escenario['paciente']->id)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('resumen.cantidad', 2)
            ->assertJsonPath('resumen.monto_total', '1500.00');

        $this->getJson('/api/pagos/planes-cuotas?entidad_id='.$paqueteB)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $planB)
            ->assertJsonPath('resumen.monto_total', '500.00');

        $this->getJson('/api/pagos/planes-cuotas?tipo_entidad=paquete_sesiones')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->anularPlan($planA)->assertOk();

        $this->getJson('/api/pagos/planes-cuotas?estado=anulado')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $planA)
            ->assertJsonPath('resumen.cantidad', 1)
            ->assertJsonPath('resumen.planes_activos', 0);

        $this->getJson('/api/pagos/planes-cuotas?paciente='.urlencode($escenario['paciente']->nombre))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_options_expose_max_quotas_alert_window_and_branch_scope(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();

        $this->getJson('/api/pagos/planes-cuotas/opciones')
            ->assertOk()
            ->assertJsonPath('data.max_cuotas', 12)
            ->assertJsonPath('data.dias_alerta', 7)
            ->assertJsonPath('data.hoy', '2026-11-25')
            ->assertJsonPath('data.payable_entities', true)
            ->assertJsonPath('data.sucursales.0.id', $escenario['branch']->id)
            ->assertJsonPath('can.create', false)
            ->assertJsonPath('can.register_payment', true);
    }

    public function test_csv_export_requires_permission_has_bom_and_audits(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlanDosCuotas($paquete);

        $contenido = $this->get('/api/pagos/planes-cuotas/exportar')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString(';', $contenido);
        $this->assertStringContainsString($escenario['paciente']->codigo, $contenido);
        $this->assertStringContainsString('1000.00', $contenido);
        $this->assertStringNotContainsString($escenario['paciente']->nombre, $contenido);

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->latest('id')
            ->first();
        $this->assertNotNull($auditoria);
        $this->assertSame('planes_cuotas', json_decode($auditoria->datos_nuevos, true)['recurso']);
    }

    public function test_csv_export_is_blocked_by_row_limit_and_permission(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlanDosCuotas($paquete);

        config(['pagos.export_max_rows' => 0]);

        $this->getJson('/api/pagos/planes-cuotas/exportar')
            ->assertStatus(422)
            ->assertJsonPath('code', 'EXPORT_TOO_LARGE');

        config(['pagos.export_max_rows' => 10000]);

        $recepcion = $this->actingAsRole('recepcion');
        $this->withBranch($recepcion, $escenario['branch']);

        $this->getJson('/api/pagos/planes-cuotas/exportar')->assertForbidden();
        $this->getJson('/api/pagos/planes-cuotas')->assertOk();
    }

    public function test_recepcion_cannot_see_edit_or_annul_actions(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);

        $recepcion = $this->actingAsRole('recepcion');
        $this->withBranch($recepcion, $escenario['branch']);

        $this->getJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertOk()
            ->assertJsonPath('can.create', false)
            ->assertJsonPath('can.edit', false)
            ->assertJsonPath('can.annul', false)
            ->assertJsonPath('can.annul_quota', false)
            ->assertJsonPath('can.export', false)
            ->assertJsonPath('can.view', true)
            ->assertJsonPath('can.register_payment', true)
            ->assertJsonPath('data.can.editar', false)
            ->assertJsonPath('data.can.anular', false);
    }

    public function test_plan_and_quota_cannot_be_deleted(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $planId = $this->crearPlanDosCuotas($paquete);
        $cuotaId = (int) $this->cuotasDe($planId)[0]['id'];

        $this->deleteJson('/api/pagos/planes-cuotas/'.$planId)
            ->assertStatus(409)
            ->assertJsonPath('code', 'PLAN_CUOTAS_DELETE_NOT_ALLOWED');

        $this->deleteJson('/api/pagos/planes-cuotas/'.$planId.'/cuotas/'.$cuotaId)
            ->assertStatus(409)
            ->assertJsonPath('code', 'CUOTA_DELETE_NOT_ALLOWED');
    }

    private function crearPlanDosCuotas(int $paqueteId): int
    {
        return (int) $this->crearPlan($paqueteId, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-15'],
        ])->assertCreated()->json('data.id');
    }
}
