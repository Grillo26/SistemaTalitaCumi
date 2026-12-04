<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use Illuminate\Support\Facades\DB;

final class MaterialExportTest extends MaterialesTestCase
{
    public function test_excel_export_is_csv_with_bom_and_audit(): void
    {
        $branch = $this->branch();
        $material = $this->material([
            'nombre' => 'Cuadernillo export',
            'precio' => '12.50',
            'stock_minimo' => 2,
        ]);
        $this->stock($material, $branch, 1);
        $this->actingAsSuperadmin();

        $contenido = $this->get('/api/inventario/materiales/exportar?formato=excel&sucursal_id='.$branch->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('Cuadernillo export', $contenido);
        $this->assertStringContainsString('12.50', $contenido);
        $this->assertStringContainsString('Stock bajo', $contenido);

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $datos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('catalogo_materiales', $datos['recurso']);
        $this->assertSame(1, $datos['cantidad']);
    }

    public function test_pdf_export_returns_pdf(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 2);
        $this->actingAsSuperadmin();

        $response = $this->get('/api/inventario/materiales/exportar?formato=pdf&sucursal_id='.$branch->id);

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_export_limit_returns_422(): void
    {
        $branch = $this->branch();
        $this->material(['nombre' => 'Uno']);
        $this->material(['nombre' => 'Dos']);
        $this->actingAsSuperadmin();

        config(['inventario.export_max_rows' => 1]);

        $this->getJson('/api/inventario/materiales/exportar?formato=excel&sucursal_id='.$branch->id)
            ->assertStatus(422)
            ->assertJsonPath('code', 'MATERIAL_EXPORTACION_MUY_GRANDE');
    }
}
