<?php

namespace Tests\Feature\Modules\Reportes;

use App\Modules\Reportes\Support\ReportePermission;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Support\Facades\DB;
use Tests\Support\ThrowingAuditRecorder;

final class IngresoPermisosTest extends ReportesTestCase
{
    public function test_permission_matrix_by_role(): void
    {
        $escenario = $this->escenarioReporte('recepcion');

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        )->assertOk();

        $this->assertTrue($response->json('can.ver'));
        $this->assertTrue($response->json('can.exportar'));
        $this->assertFalse($response->json('can.ver_semanal'));
        $this->assertFalse($response->json('can.ver_rango'));
        $this->assertFalse($response->json('can.ver_consolidado'));

        $this->assertTrue($escenario['user']->hasPermissionTo(ReportePermission::VER));
        $this->assertTrue($escenario['user']->hasPermissionTo(ReportePermission::EXPORT));
        $this->assertFalse($escenario['user']->hasPermissionTo(ReportePermission::VER_SEMANAL));
        $this->assertFalse($escenario['user']->hasPermissionTo(ReportePermission::VER_RANGO));
        $this->assertFalse($escenario['user']->hasPermissionTo(ReportePermission::VER_CONSOLIDADO));
    }

    public function test_administration_has_all_report_permissions(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        )->assertOk();

        $this->assertTrue($response->json('can.ver'));
        $this->assertTrue($response->json('can.ver_semanal'));
        $this->assertTrue($response->json('can.ver_rango'));
        $this->assertTrue($response->json('can.ver_consolidado'));
        $this->assertTrue($response->json('can.exportar'));
    }

    public function test_generation_is_fail_closed_if_audit_is_unavailable(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->app->instance(AuditRecorderContract::class, new ThrowingAuditRecorder);

        $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(503)
            ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');
    }

    public function test_generation_and_export_leave_audit_rows_with_filters(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '125.00', 'efectivo', '2026-11-25');

        $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        )->assertOk();

        $this->get(
            '/api/reportes/ingresos/exportar?formato=excel&tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        )->assertOk();

        $generacion = DB::table('bitacora')
            ->where('modulo', 'reportes')
            ->where('entidad', 'reporte_ingresos')
            ->where('accion', 'CONSULTAR')
            ->first();

        $this->assertNotNull($generacion);
        $generacionDatos = json_decode((string) $generacion->datos_nuevos, true);
        $this->assertSame('diario', $generacionDatos['contexto']['filtros']['tipo']);
        $this->assertSame($escenario['branch']->id, $generacionDatos['contexto']['filtros']['sucursal_id']);

        $exportacion = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->first();

        $this->assertNotNull($exportacion);
        $exportacionDatos = json_decode((string) $exportacion->datos_nuevos, true);
        $this->assertSame('reportes_ingresos', $exportacionDatos['recurso']);
        $this->assertSame('diario', $exportacionDatos['filtros']['tipo']);
    }
}
