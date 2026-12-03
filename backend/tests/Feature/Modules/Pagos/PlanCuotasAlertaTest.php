<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\PlanCuotas\CuotasAlertaContract;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Support\Facades\DB;
use Tests\Support\ThrowingAuditRecorder;

/**
 * [08.05/RF-009, RF-016, CU-03, CA-005, CA-006, CA-009]
 */
final class PlanCuotasAlertaTest extends PlanCuotasTestCase
{
    public function test_ca005_ca006_alerts_show_due_soon_and_overdue_quotas(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);

        $this->crearPlan($paquete, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-11-20'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-11-28'],
        ])->assertCreated();

        $response = $this->getJson('/api/pagos/planes-cuotas/alertas')
            ->assertOk()
            ->assertJsonPath('dias_alerta', 7)
            ->assertJsonPath('hoy', '2026-11-25')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.estado', 'vencida')
            ->assertJsonPath('data.0.dias_para_vencer', -5)
            ->assertJsonPath('data.1.estado', 'por_vencer')
            ->assertJsonPath('data.1.dias_para_vencer', 3)
            ->assertJsonPath('data.1.saldo', '500.00');

        $this->assertNotNull($response->json('data.0.telefono'));
        $this->assertSame($escenario['paciente']->codigo, $response->json('data.0.paciente_codigo'));

        $this->getJson('/api/pagos/planes-cuotas/alertas?estado=vencida')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.estado', 'vencida');

        $this->getJson('/api/pagos/planes-cuotas/alertas?estado=por_vencer')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.estado', 'por_vencer');

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'cuota_alerta')
            ->where('accion', 'CONSULTAR')
            ->latest('id')
            ->first();
        $this->assertNotNull($auditoria);
    }

    public function test_alerts_respect_branch_scope(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-11-28'],
        ])->assertCreated();

        $branchB = $this->branch();

        $this->getJson('/api/pagos/planes-cuotas/alertas?sucursal_id='.$branchB->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_phone_is_hidden_without_tutor_contact_permission(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-11-28'],
        ])->assertCreated();

        $sinContacto = $this->actingAsWithPermissions([PlanCuotasPermission::VIEW], $escenario['branch']);

        $this->getJson('/api/pagos/planes-cuotas/alertas')
            ->assertOk()
            ->assertJsonPath('data.0.telefono', null)
            ->assertJsonPath('can.view_contact', false);
    }

    public function test_contract_returns_alerts_for_9_2_without_phone(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlan($paquete, [
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-11-20'],
            ['monto' => '500.00', 'fecha_vencimiento' => '2026-11-28'],
        ])->assertCreated();

        $contrato = app(CuotasAlertaContract::class);
        $items = $contrato->alertas([$escenario['branch']->id], '2026-11-25', 7);

        $this->assertCount(2, $items);
        $this->assertSame('vencida', $items[0]->estado);
        $this->assertSame(-5, $items[0]->diasParaVencer);
        $this->assertSame('500.00', $items[0]->saldo);
        $this->assertSame($escenario['paciente']->codigo, $items[0]->pacienteCodigo);
        $this->assertFalse(property_exists($items[0], 'telefono'));

        $this->assertCount(1, $contrato->alertas([$escenario['branch']->id], '2026-11-25', 7, 'por_vencer'));
        $this->assertSame([], $contrato->alertas([], '2026-11-25', 7));
    }

    public function test_alert_access_is_fail_closed_if_audit_is_unavailable(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario, ['monto_esperado' => '1000.00']);
        $this->crearPlan($paquete, [
            ['monto' => '1000.00', 'fecha_vencimiento' => '2026-11-28'],
        ])->assertCreated();

        $this->app->instance(AuditRecorderContract::class, new ThrowingAuditRecorder);

        $this->getJson('/api/pagos/planes-cuotas/alertas')
            ->assertStatus(503)
            ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');
    }
}
