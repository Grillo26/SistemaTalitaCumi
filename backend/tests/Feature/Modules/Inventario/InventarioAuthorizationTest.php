<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Models\CategoriaInventario;

final class InventarioAuthorizationTest extends InventarioTestCase
{
    public function test_reception_is_read_only(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, ['version' => 1]);
        $category = $this->categoria();

        $user = $this->actingAsRole('recepcion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->getJson('/api/inventario/general/articulos')->assertOk();
        $this->getJson("/api/inventario/general/articulos/{$articulo->id}")->assertOk();
        $this->getJson("/api/inventario/general/articulos/{$articulo->id}/historial")->assertOk();
        $this->getJson('/api/inventario/general/opciones')->assertOk();

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($branch, [
            'nombre' => 'No permitido',
        ]))->assertForbidden();

        $this->patchJson("/api/inventario/general/articulos/{$articulo->id}", [
            'nombre' => 'No permitido',
            'categoria_id' => $category->id,
            'version' => 1,
        ])->assertForbidden();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload())
            ->assertForbidden();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", $this->bajaPayload())
            ->assertForbidden();

        $this->getJson('/api/inventario/general/articulos/exportar?formato=excel')->assertForbidden();
        $this->getJson("/api/inventario/general/articulos/{$articulo->id}/historial/exportar?formato=excel")
            ->assertForbidden();

        $this->getJson('/api/inventario/general/categorias')->assertForbidden();
        $this->postJson('/api/inventario/general/categorias', ['nombre' => 'No permitida'])
            ->assertForbidden();
        $this->deleteJson('/api/inventario/general/categorias/'.$category->id)->assertForbidden();
    }

    public function test_administracion_can_manage_global_categories_and_export_its_branches(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch);
        CategoriaInventario::factory()->create(['nombre' => 'Herramientas']);

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->getJson('/api/inventario/general/articulos')->assertOk();
        $this->getJson('/api/inventario/general/articulos/exportar?formato=excel&sucursal_id='.$branch->id)
            ->assertOk();
        $this->getJson('/api/inventario/general/categorias')->assertOk();
        $this->postJson('/api/inventario/general/categorias', [
            'nombre' => 'Nueva categoría',
        ])->assertCreated();

        $this->getJson("/api/inventario/general/articulos/{$articulo->id}")->assertOk();
    }
}
