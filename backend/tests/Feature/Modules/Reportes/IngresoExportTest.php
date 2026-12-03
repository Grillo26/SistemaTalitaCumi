<?php

namespace Tests\Feature\Modules\Reportes;

use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Support\Facades\DB;
use Tests\Support\ThrowingAuditRecorder;

final class IngresoExportTest extends ReportesTestCase
{
    public function test_excel_export_is_csv_with_bom_and_semicolon(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '125.00', 'efectivo', '2026-11-25');

        $contenido = $this->get(
            '/api/reportes/ingresos/exportar?formato=excel&tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        )
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString(';', $contenido);
        $this->assertStringContainsString('CONCEPTO', $contenido);
        $this->assertStringContainsString('Paquetes de sesiones', $contenido);

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertTrue((bool) $auditoria->critico);
        $datos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('reportes_ingresos', $datos['recurso']);
        $this->assertSame('excel', $datos['filtros']['formato']);
    }

    public function test_pdf_export_returns_a_pdf(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '125.00', 'efectivo', '2026-11-25');

        $response = $this->get(
            '/api/reportes/ingresos/exportar?formato=pdf&tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        );

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_export_limit_returns_422(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '125.00', 'efectivo', '2026-11-25');

        config(['reportes.export_max_rows' => 1]);

        $this->getJson(
            '/api/reportes/ingresos/exportar?formato=excel&tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_EXPORT_TOO_LARGE');
    }

    public function test_export_is_fail_closed_if_audit_is_unavailable(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '125.00', 'efectivo', '2026-11-25');

        $this->app->instance(AuditRecorderContract::class, new ThrowingAuditRecorder);

        $this->getJson(
            '/api/reportes/ingresos/exportar?formato=excel&tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        )
            ->assertStatus(503)
            ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');
    }

    public function test_reception_can_export_daily_but_not_weekly(): void
    {
        $escenario = $this->escenarioReporte('recepcion');
        $this->pagoPaquete($escenario, '125.00', 'efectivo', '2026-11-25');

        $this->get(
            '/api/reportes/ingresos/exportar?formato=excel&tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        )->assertOk();

        $this->getJson(
            '/api/reportes/ingresos/exportar?formato=excel&tipo=semanal&semana=2026-11-25&sucursal_id='.
            $escenario['branch']->id,
        )
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_TIPO_NO_PERMITIDO');
    }
}
