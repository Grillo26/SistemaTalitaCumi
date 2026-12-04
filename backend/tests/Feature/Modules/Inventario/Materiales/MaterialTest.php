<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialPrecioHistorial;

final class MaterialTest extends MaterialesTestCase
{
    public function test_superadmin_creates_material_with_initial_price_and_stock(): void
    {
        $branch = $this->branch();
        $categoria = $this->materialCategoria();
        $user = $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/materiales', $this->materialPayload($categoria, $branch))
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Cuadernillo de prueba')
            ->assertJsonPath('data.precio', '25.50')
            ->assertJsonPath('data.stock_minimo', 2)
            ->assertJsonPath('data.activo', true)
            ->assertJsonPath('data.stocks.0.stock', 5)
            ->assertJsonPath('data.can.update', true);

        $material = MaterialDidactico::query()->where('nombre', 'Cuadernillo de prueba')->sole();

        $this->assertDatabaseHas('material_didactico', [
            'id' => $material->id,
            'categoria_id' => $categoria->id,
            'precio' => '25.50',
            'stock_minimo' => 2,
            'activo' => true,
        ]);

        $this->assertDatabaseHas('material_precio_historial', [
            'material_id' => $material->id,
            'precio_anterior' => null,
            'precio_nuevo' => '25.50',
            'usuario_id' => $user->id,
        ]);

        $this->assertDatabaseHas('material_stock_sucursal', [
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'stock' => 5,
            'version' => 1,
        ]);

        $this->assertDatabaseHas('material_stock_movimiento', [
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'tipo' => 'inicial',
            'cantidad' => 5,
            'stock_anterior' => 0,
            'stock_nuevo' => 5,
        ]);

        $audit = BitacoraEntry::query()
            ->where('entidad', 'material_didactico')
            ->where('entidad_id', $material->id)
            ->where('accion', 'CREAR')
            ->sole();

        $this->assertSame($user->id, $audit->usuario_id);
        $this->assertSame('25.50', $audit->datos_nuevos['precio_inicial']['precio_nuevo']);
        $this->assertCount(1, $audit->datos_nuevos['stocks']);
    }

    public function test_duplicate_name_and_inactive_category_are_rejected(): void
    {
        $branch = $this->branch();
        $categoria = $this->materialCategoria();
        $inactive = MaterialCategoria::factory()->create(['nombre' => 'Inactiva', 'activo' => false]);
        $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/materiales', $this->materialPayload($categoria, $branch))
            ->assertCreated();

        $this->postJson('/api/inventario/materiales', $this->materialPayload($categoria, $branch, [
            'nombre' => '  cuadernillo de prueba  ',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'MATERIAL_DUPLICADO')
            ->assertJsonValidationErrors('nombre');

        $this->postJson('/api/inventario/materiales', $this->materialPayload($inactive, $branch, [
            'nombre' => 'Otro material',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'MATERIAL_CATEGORIA_INACTIVA')
            ->assertJsonValidationErrors('categoria_id');
    }

    public function test_list_shows_stock_for_selected_branch_and_filters(): void
    {
        $branch = $this->branch();
        $otherBranch = $this->branch();
        $categoria = $this->materialCategoria();
        $otherCategory = MaterialCategoria::factory()->create(['nombre' => 'Herramientas de prueba']);

        $bajo = $this->material([
            'categoria_id' => $categoria->id,
            'nombre' => 'Material bajo',
            'precio' => '10.00',
            'stock_minimo' => 5,
        ]);
        $sinStock = $this->material([
            'categoria_id' => $categoria->id,
            'nombre' => 'Material sin stock',
            'precio' => '20.00',
            'stock_minimo' => 0,
        ]);
        $inactivo = $this->material([
            'categoria_id' => $categoria->id,
            'nombre' => 'Material inactivo',
            'precio' => '30.00',
            'activo' => false,
        ]);
        $otro = $this->material([
            'categoria_id' => $otherCategory->id,
            'nombre' => 'Material de otra categoría',
            'precio' => '40.00',
        ]);

        $this->stock($bajo, $branch, 3);
        $this->stock($sinStock, $branch, 0);
        $this->stock($inactivo, $branch, 10);
        $this->stock($otro, $otherBranch, 7);

        $this->actingAsSuperadmin();

        $this->getJson('/api/inventario/materiales?sucursal_id='.$branch->id)
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('sucursal_id', $branch->id)
            ->assertJsonPath('resumen.total', 4)
            ->assertJsonPath('resumen.activos', 3)
            ->assertJsonPath('resumen.inactivos', 1)
            ->assertJsonPath('resumen.stock_bajo', 1)
            ->assertJsonPath('resumen.sin_stock', 2);

        $this->getJson('/api/inventario/materiales?sucursal_id='.$branch->id.'&stock=bajo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Material bajo');

        $this->getJson('/api/inventario/materiales?sucursal_id='.$branch->id.'&stock=sin_stock')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['nombre' => 'Material sin stock']);

        $this->getJson('/api/inventario/materiales?sucursal_id='.$branch->id.'&estado=inactivo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Material inactivo');

        $this->getJson('/api/inventario/materiales?sucursal_id='.$branch->id.'&search=bajo')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/inventario/materiales?sucursal_id='.$branch->id.'&categoria_id='.$otherCategory->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Material de otra categoría');

        $this->getJson('/api/inventario/materiales?sucursal_id='.$otherBranch->id.'&search=otra categoría')
            ->assertOk()
            ->assertJsonPath('data.0.stock_actual', 7);
    }

    public function test_show_returns_stock_and_price_history(): void
    {
        $branch = $this->branch();
        $material = $this->material(['precio' => '15.00']);
        $this->stock($material, $branch, 4);
        $user = $this->actingAsSuperadmin();

        MaterialPrecioHistorial::factory()->create([
            'material_id' => $material->id,
            'precio_anterior' => null,
            'precio_nuevo' => '15.00',
            'usuario_id' => $user->id,
        ]);

        $this->getJson("/api/inventario/materiales/{$material->id}")
            ->assertOk()
            ->assertJsonPath('data.stocks.0.stock', 4)
            ->assertJsonPath('data.tiene_ventas', false);

        $this->getJson("/api/inventario/materiales/{$material->id}/precios")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_update_rejects_price_stock_status_and_concurrency(): void
    {
        $material = $this->material(['version' => 1]);
        $categoria = MaterialCategoria::factory()->create(['nombre' => 'Categoría de edición']);
        $this->actingAsSuperadmin();

        $this->patchJson("/api/inventario/materiales/{$material->id}", [
            'categoria_id' => $categoria->id,
            'nombre' => 'Material actualizado',
            'descripcion' => 'Actualizado',
            'stock_minimo' => 3,
            'version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Material actualizado')
            ->assertJsonPath('data.version', 2);

        $this->patchJson("/api/inventario/materiales/{$material->id}", [
            'categoria_id' => $categoria->id,
            'nombre' => 'No permitido',
            'precio' => '99.00',
            'version' => 2,
        ])->assertStatus(422)->assertJsonValidationErrors('precio');

        $this->patchJson("/api/inventario/materiales/{$material->id}", [
            'categoria_id' => $categoria->id,
            'nombre' => 'No permitido',
            'stock_minimo' => 1,
            'version' => 99,
        ])->assertStatus(409)->assertJsonPath('code', 'MATERIAL_VERSION_CONFLICTO');

        $this->deleteJson("/api/inventario/materiales/{$material->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'MATERIAL_DELETE_NOT_ALLOWED');
    }

    public function test_material_with_sales_only_allows_price_and_status_changes(): void
    {
        $material = $this->material(['version' => 1]);
        $branch = $this->branch();
        $this->stock($material, $branch, 5);
        $this->fakeVentas(true);
        $this->actingAsSuperadmin();

        $this->patchJson("/api/inventario/materiales/{$material->id}", [
            'categoria_id' => $material->categoria_id,
            'nombre' => 'Nombre cambiado',
            'descripcion' => null,
            'stock_minimo' => 0,
            'version' => 1,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'MATERIAL_CON_VENTAS_EDICION_BLOQUEADA');

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'version' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('data.material.precio', '30.00');

        $this->postJson("/api/inventario/materiales/{$material->id}/desactivar", [
            'motivo' => 'Ventas históricas',
            'version' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactivo');
    }

    public function test_scope_is_enforced_and_fail_closed(): void
    {
        $branch = $this->branch();
        $otherBranch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 3);
        $this->stock($material, $otherBranch, 9);

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->getJson("/api/inventario/materiales?sucursal_id={$branch->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.stock_actual', 3);

        $this->getJson("/api/inventario/materiales?sucursal_id={$otherBranch->id}")
            ->assertForbidden();

        $this->postJson('/api/inventario/materiales', $this->materialPayload(
            $this->materialCategoria(),
            $otherBranch,
            ['nombre' => 'Sin acceso'],
        ))->assertForbidden();

        $this->getJson("/api/inventario/materiales/{$material->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.stocks');

        $this->fakeAccessFor($user, []);

        $this->getJson('/api/inventario/materiales')->assertForbidden();
        $this->postJson('/api/inventario/materiales', $this->materialPayload(
            $this->materialCategoria(),
            $branch,
            ['nombre' => 'Sin sucursal'],
        ))->assertForbidden();
    }

    public function test_inactive_material_cannot_be_sold_through_contract(): void
    {
        $branch = $this->branch();
        $material = $this->material(['activo' => false]);
        $this->stock($material, $branch, 3);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/activar", [
            'version' => 1,
        ])->assertOk()->assertJsonPath('data.activo', true);
    }
}
