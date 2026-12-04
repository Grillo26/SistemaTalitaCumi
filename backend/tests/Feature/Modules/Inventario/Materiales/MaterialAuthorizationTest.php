<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Models\MaterialDidactico;

final class MaterialAuthorizationTest extends MaterialesTestCase
{
    public function test_reception_is_read_only(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 5);
        $categoria = $this->materialCategoria();

        $user = $this->actingAsRole('recepcion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->getJson('/api/inventario/materiales')->assertOk();
        $this->getJson("/api/inventario/materiales/{$material->id}")->assertOk();
        $this->getJson("/api/inventario/materiales/{$material->id}/precios")->assertOk();
        $this->getJson("/api/inventario/materiales/{$material->id}/stock/movimientos")->assertOk();

        $this->postJson('/api/inventario/materiales', $this->materialPayload($categoria, $branch, [
            'nombre' => 'No permitido',
        ]))->assertForbidden();

        $this->patchJson("/api/inventario/materiales/{$material->id}", [
            'categoria_id' => $categoria->id,
            'nombre' => 'No permitido',
            'stock_minimo' => 0,
            'version' => 1,
        ])->assertForbidden();

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload())
            ->assertForbidden();
        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch))
            ->assertForbidden();
        $this->postJson("/api/inventario/materiales/{$material->id}/desactivar", [
            'motivo' => 'No permitido',
            'version' => 1,
        ])->assertForbidden();

        $this->getJson('/api/inventario/materiales/exportar?formato=excel')->assertForbidden();
        $this->getJson('/api/inventario/materiales/categorias')->assertForbidden();
        $this->postJson('/api/inventario/materiales/categorias', ['nombre' => 'No permitida'])
            ->assertForbidden();
    }

    public function test_administracion_can_manage_catalog_in_its_scope(): void
    {
        $branch = $this->branch();
        $categoria = $this->materialCategoria();

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->postJson('/api/inventario/materiales', $this->materialPayload($categoria, $branch))
            ->assertCreated();

        $material = MaterialDidactico::query()->sole();

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload())
            ->assertOk();

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch, [
            'stock_nuevo' => 9,
            'version' => 1,
        ]))->assertOk();

        $this->getJson('/api/inventario/materiales/exportar?formato=excel&sucursal_id='.$branch->id)
            ->assertOk();

        $this->getJson('/api/inventario/materiales/categorias')->assertOk();
        $this->postJson('/api/inventario/materiales/categorias', [
            'nombre' => 'Categoría de administración',
        ])->assertCreated();
    }
}
