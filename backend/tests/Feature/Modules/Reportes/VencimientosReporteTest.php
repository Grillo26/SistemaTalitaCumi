<?php

namespace Tests\Feature\Modules\Reportes;

use App\Modules\CatalogoServicios\Models\Area;
use App\Modules\Reportes\Support\Vencimientos\VencimientoPermission;
use Illuminate\Support\Facades\DB;

/**
 * [09.3/RF-001, RF-002, RF-003, RF-004, RF-005, RF-006, RF-007, RF-009,
 * RF-010, RF-011, RF-013, RF-014]
 */
final class VencimientosReporteTest extends ReportesTestCase
{
    public function test_report_classifies_expired_renewed_not_renewed_and_due_soon(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $vencidaRenovada = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'monto_esperado' => '0.00',
        ]);

        $servicioSecundario = $this->servicioTerapia(['nombre' => 'Terapia secundaria']);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2026-10-31',
            'servicio_id' => $servicioSecundario->id,
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2027-01-01',
            'paquete_origen_id' => $vencidaRenovada,
            'monto_esperado' => '0.00',
        ]);

        $response = $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id,
        )->assertOk()
            ->assertJsonPath('ventana_dias', 7)
            ->assertJsonPath('hoy', '2026-11-25')
            ->assertJsonPath('resumen.total', 3)
            ->assertJsonPath('resumen.vencidas', 2)
            ->assertJsonPath('resumen.vencidas_renovadas', 1)
            ->assertJsonPath('resumen.vencidas_no_renovadas', 1)
            ->assertJsonPath('resumen.por_vencer', 1);

        $filas = collect($response->json('data'));
        $this->assertSame('vencida', $filas[0]['estado']);
        $this->assertTrue($filas[0]['renovada']);
        $this->assertSame('Vencida renovada', $filas[0]['estado_label']);
        $this->assertSame('vencida', $filas[1]['estado']);
        $this->assertFalse($filas[1]['renovada']);
        $this->assertSame('Vencida no renovada', $filas[1]['estado_label']);
        $this->assertSame('por_vencer', $filas[2]['estado']);
        $this->assertSame('Por vencer', $filas[2]['estado_label']);
    }

    public function test_filters_by_area_service_professional_and_period(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $areaSecundaria = Area::factory()->create();
        $servicioSecundario = $this->servicioTerapia([
            'area_id' => $areaSecundaria->id,
            'nombre' => 'Servicio de otra área',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'servicio_id' => $escenario['servicio']->id,
            'profesional_id' => $escenario['profesional']->id,
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2026-10-31',
            'servicio_id' => $servicioSecundario->id,
            'monto_esperado' => '0.00',
        ]);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.'&area_id='.$areaSecundaria->id,
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.area.id', $areaSecundaria->id);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.
            '&servicio_id='.$servicioSecundario->id,
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.servicio.id', $servicioSecundario->id);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.
            '&profesional_id='.$escenario['profesional']->id,
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.profesional.id', $escenario['profesional']->id);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.
            '&periodo_desde=2026-10-01&periodo_hasta=2026-10-31',
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.fecha_fin', '2026-10-31');
    }

    public function test_area_filter_works_for_group_inscriptions(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $sala = $escenario['sala'];

        $this->inscripcionFila($escenario, [
            'sala_id' => $sala->id,
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'monto_esperado' => '0.00',
        ]);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.
            '&area_id='.$sala->area_id,
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.tipo_entidad', 'inscripcion_sala')
            ->assertJsonPath('data.0.area.id', $sala->area_id);
    }

    public function test_filters_state_and_renovation_without_changing_summary(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paquete = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2026-10-31',
            'servicio_id' => $this->servicioTerapia(['nombre' => 'Servicio de no renovada'])->id,
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2027-01-01',
            'paquete_origen_id' => $paquete,
            'monto_esperado' => '0.00',
        ]);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.
            '&estado=por_vencer',
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 3)
            ->assertJsonPath('resumen.por_vencer', 1)
            ->assertJsonPath('data.0.estado', 'por_vencer');

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.
            '&renovacion=no_renovadas',
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 3)
            ->assertJsonPath('resumen.vencidas', 2)
            ->assertJsonPath('data.0.estado', 'vencida');
    }

    public function test_retired_entities_are_excluded_by_default_and_can_be_included(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paquete = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'monto_esperado' => '0.00',
        ]);

        DB::table('paquete_sesiones')->where('id', $paquete)->update(['estado' => 'retirado']);

        $this->getJson('/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 0);

        $this->getJson(
            '/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id.'&incluir_retiradas=1',
        )
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.retirada', true);
    }

    public function test_branch_scope_is_respected(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $otra = $this->branch();

        $this->getJson('/api/reportes/vencimientos?sucursal_id='.$otra->id)
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_SUCURSAL_NO_ACCESIBLE');
    }

    public function test_reception_can_view_but_not_export_or_configure(): void
    {
        $escenario = $this->escenarioReporte('recepcion');

        $this->getJson('/api/reportes/vencimientos?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('can.exportar', false);

        $this->getJson('/api/reportes/vencimientos/exportar?formato=excel')
            ->assertStatus(403);

        $this->assertTrue($escenario['user']->hasPermissionTo(VencimientoPermission::VER));
        $this->assertFalse($escenario['user']->hasPermissionTo(VencimientoPermission::EXPORTAR));
    }

    public function test_options_return_catalogs_and_window(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $response = $this->getJson(
            '/api/reportes/vencimientos/opciones?sucursal_id='.$escenario['branch']->id,
        )->assertOk()
            ->assertJsonPath('data.ventana_dias', 7)
            ->assertJsonPath('data.hoy', '2026-11-25');

        $this->assertNotEmpty($response->json('data.areas'));
        $this->assertNotEmpty($response->json('data.servicios'));
        $this->assertNotEmpty($response->json('data.profesionales'));
        $this->assertCount(2, $response->json('data.tipos'));
    }

    public function test_excel_and_pdf_exports_and_audit(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'monto_esperado' => '0.00',
        ]);

        $csv = $this->get(
            '/api/reportes/vencimientos/exportar?formato=excel&sucursal_id='.$escenario['branch']->id,
        )
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Paciente', $csv);
        $this->assertStringContainsString('Vencida', $csv);

        $pdf = $this->get(
            '/api/reportes/vencimientos/exportar?formato=pdf&sucursal_id='.$escenario['branch']->id,
        );

        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame(
            'reportes_vencimientos',
            json_decode((string) $auditoria->datos_nuevos, true)['recurso'],
        );
    }

    public function test_export_limit_is_enforced(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2026-09-30',
            'monto_esperado' => '0.00',
        ]);

        config(['reportes.vencimientos.export_max_rows' => 0]);

        $this->getJson('/api/reportes/vencimientos/exportar?formato=excel')
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_EXPORT_TOO_LARGE');
    }

    public function test_permission_seeders_assign_expected_matrix(): void
    {
        $recepcion = $this->userWithRole('recepcion');
        $admin = $this->userWithRole('administracion');
        $superadmin = $this->userWithRole('superadmin');

        $this->assertTrue($recepcion->hasPermissionTo(VencimientoPermission::VER));
        $this->assertFalse($recepcion->hasPermissionTo(VencimientoPermission::EXPORTAR));
        $this->assertTrue($admin->hasPermissionTo(VencimientoPermission::EXPORTAR));
        $this->assertTrue($superadmin->hasPermissionTo(VencimientoPermission::EXPORTAR));
        $this->assertTrue($admin->hasPermissionTo(VencimientoPermission::VER));
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    private function paqueteAlerta(array $escenario, array $overrides = []): int
    {
        return $this->paqueteFila($escenario, $overrides);
    }
}
