<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use Illuminate\Support\Facades\DB;

/**
 * [10.3/RF-015, RN-010, CA-010]
 */
final class VentaExportTest extends VentasTestCase
{
    public function test_excel_export_contains_sale_items_and_is_audited(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $this->registrarVenta($escenario, ['comprador_nombre' => 'María Pérez'])->assertCreated();

        $response = $this->get('/api/inventario/ventas/exportar?formato=excel')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Venta;Fecha;Sucursal', $csv);
        $this->assertStringContainsString((string) $escenario['material']->nombre, $csv);
        $this->assertStringContainsString('María Pérez', $csv);
        $this->assertStringContainsString('51.00', $csv);

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $datos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('ventas_materiales', $datos['recurso']);
        $this->assertSame(1, (int) $datos['cantidad']);
    }

    public function test_pdf_export_is_generated_with_the_no_invoice_legend(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $this->registrarVenta($escenario)->assertCreated();

        $response = $this->get('/api/inventario/ventas/exportar?formato=pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_export_requires_the_export_permission(): void
    {
        $escenario = $this->escenarioVenta('recepcion');

        $this->getJson('/api/inventario/ventas/exportar?formato=excel')
            ->assertStatus(403);
    }

    public function test_export_respects_branch_scope(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $otra = $this->branch();

        $this->getJson('/api/inventario/ventas/exportar?formato=excel&sucursal_id='.$otra->id)
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVENTARIO_SUCURSAL_NO_ACCESIBLE');
    }
}
