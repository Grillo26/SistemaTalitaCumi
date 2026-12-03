<?php

namespace Tests\Feature\Modules\Pagos;

final class CajaConsultaTest extends CajaTestCase
{
    public function test_ca009_cierres_are_listed_with_period_and_status_filters(): void
    {
        $escenario = $this->escenarioCaja('administracion');
        $this->abrirCaja($escenario, '200.00')->assertCreated();
        $this->cerrarCaja($escenario, '200.00')->assertCreated();

        $this->getJson('/api/pagos/caja/cierres?sucursal_id='.$escenario['branch']->id.'&periodo_desde=2026-11-01&periodo_hasta=2026-11-30')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.fecha', '2026-11-25')
            ->assertJsonPath('data.0.estado', 'vigente')
            ->assertJsonPath('data.0.esperado_efectivo', '200.00')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/pagos/caja/cierres?estado=reemplazado')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/pagos/caja/cierres?periodo_desde=2026-11-30&periodo_hasta=2026-11-01')->assertStatus(422);
        $this->getJson('/api/pagos/caja/cierres?per_page=51')->assertStatus(422);
        $this->getJson('/api/pagos/caja/cierres?sort=monto;drop')->assertStatus(422);
    }

    public function test_ca010_listing_and_detail_are_scoped_to_the_user_branch(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $cierre = $this->cerrarCaja($escenario, '200.00')->assertCreated()->json('data');

        $otra = $this->branch();
        $otro = $this->actingAsRole('recepcion');
        $this->withBranch($otro, $otra);

        $this->getJson('/api/pagos/caja/cierres')->assertOk()->assertJsonCount(0, 'data');

        $this->getJson('/api/pagos/caja/cierres?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/pagos/caja/cierres/'.$cierre['id'])
            ->assertNotFound()
            ->assertJsonPath('code', 'CAJA_CIERRE_NOT_FOUND');
    }

    public function test_csv_export_has_bom_delimiter_and_no_patient_names(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000301',
            'monto' => '100.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'efectivo',
        ]);
        $this->registrarGasto($escenario, '30.00', ['clave_idempotencia' => 'gasto-csv-01'])->assertCreated();

        $cierre = $this->cerrarCaja($escenario, '270.00')->assertCreated()->json('data');

        $contenido = $this->get('/api/pagos/caja/cierres/'.$cierre['id'].'/exportar')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('T-000301', $contenido);
        $this->assertStringContainsString('Limpieza del aula', $contenido);
        $this->assertStringContainsString(';', $contenido);
        $this->assertStringNotContainsString((string) $escenario['paciente']->nombre, $contenido);
    }

    public function test_gasto_delete_is_always_409_even_for_admin(): void
    {
        $escenario = $this->escenarioCaja('administracion');
        $this->abrirCaja($escenario)->assertCreated();
        $gasto = $this->registrarGasto($escenario, '10.00', ['clave_idempotencia' => 'gasto-del-01'])->assertCreated();

        $this->deleteJson('/api/pagos/caja/gastos/'.$gasto->json('data.id'))
            ->assertStatus(409)
            ->assertJsonPath('code', 'GASTO_DELETE_NOT_ALLOWED');
    }

    public function test_can_flags_reflect_permissions(): void
    {
        $escenario = $this->escenarioCaja('recepcion');
        $this->abrirCaja($escenario)->assertCreated();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('can.view', true)
            ->assertJsonPath('can.open', true)
            ->assertJsonPath('can.close', true)
            ->assertJsonPath('can.reopen', false)
            ->assertJsonPath('can.gasto_anular', false)
            ->assertJsonPath('can.export', false);
    }

    public function test_listing_other_branch_cash_is_404_for_day_detail(): void
    {
        $escenario = $this->escenarioCaja();
        $ajena = $this->branch();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$ajena->id)
            ->assertNotFound()
            ->assertJsonPath('code', 'CAJA_NOT_FOUND');
    }
}
