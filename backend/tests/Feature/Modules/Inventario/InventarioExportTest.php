<?php

namespace Tests\Feature\Modules\Inventario;

use Illuminate\Support\Facades\DB;

final class InventarioExportTest extends InventarioTestCase
{
    public function test_excel_export_is_csv_with_bom_headers_and_audit(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, [
            'nombre' => 'Escoba',
            'descripcion' => 'Cerdas suaves',
            'cantidad' => 3,
            'estado' => 'bueno',
        ]);

        $this->actingAsSuperadmin();

        $contenido = $this->get('/api/inventario/general/articulos/exportar?formato=excel')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString(';', $contenido);
        $this->assertStringContainsString('ARTÍCULO', mb_strtoupper($contenido));
        $this->assertStringContainsString('Escoba', $contenido);
        $this->assertStringContainsString('Cerdas suaves', $contenido);
        $this->assertStringContainsString('Bueno', $contenido);

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $datos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('inventario_general', $datos['recurso']);
        $this->assertSame(1, $datos['cantidad']);
    }

    public function test_pdf_export_returns_pdf(): void
    {
        $branch = $this->branch();
        $this->articulo($branch);
        $this->actingAsSuperadmin();

        $response = $this->get('/api/inventario/general/articulos/exportar?formato=pdf');

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_history_can_be_exported_to_excel_and_pdf(): void
    {
        $branch = $this->branch();
        $user = $this->actingAsSuperadmin();
        $articulo = $this->articulo($branch, ['version' => 1]);

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'cantidad' => 2,
            'estado' => 'regular',
            'fecha' => now()->toDateString(),
        ]))->assertCreated();

        $csv = $this->get("/api/inventario/general/articulos/{$articulo->id}/historial/exportar?formato=excel")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Conteo', $csv);
        $this->assertStringContainsString('Regular', $csv);

        $this->get("/api/inventario/general/articulos/{$articulo->id}/historial/exportar?formato=pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $datos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('inventario_historial', $datos['recurso']);
        $this->assertSame($user->id, (int) $auditoria->usuario_id);
    }

    public function test_export_limit_returns_422(): void
    {
        $branch = $this->branch();
        $this->articulo($branch, ['nombre' => 'Uno']);
        $this->articulo($branch, ['nombre' => 'Dos']);
        $this->actingAsSuperadmin();

        config(['inventario.export_max_rows' => 1]);

        $this->getJson('/api/inventario/general/articulos/exportar?formato=excel')
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVENTARIO_EXPORTACION_MUY_GRANDE');
    }
}
