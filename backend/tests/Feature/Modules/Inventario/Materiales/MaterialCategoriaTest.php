<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\MaterialCategoria;

final class MaterialCategoriaTest extends MaterialesTestCase
{
    public function test_superadmin_creates_updates_and_lists_categories(): void
    {
        $this->actingAsSuperadmin();
        $user = auth()->user();

        $this->postJson('/api/inventario/materiales/categorias', [
            'nombre' => '  Enciclopedias  ',
            'descripcion' => 'Material de consulta',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Enciclopedias')
            ->assertJsonPath('data.estado', 'activo');

        $categoria = MaterialCategoria::query()->where('nombre', 'Enciclopedias')->sole();

        $audit = BitacoraEntry::query()
            ->where('entidad', 'material_categoria')
            ->where('entidad_id', $categoria->id)
            ->sole();
        $this->assertSame('CREAR', $audit->accion);

        $this->patchJson("/api/inventario/materiales/categorias/{$categoria->id}", [
            'nombre' => 'Enciclopedia',
            'descripcion' => 'Actualizada',
            'version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Enciclopedia')
            ->assertJsonPath('data.version', 2);

        $this->getJson('/api/inventario/materiales/categorias?search=Enciclopedia')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame($user->id, $audit->usuario_id);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/materiales/categorias', ['nombre' => 'Cuadernillos'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'MATERIAL_CATEGORIA_DUPLICADA')
            ->assertJsonValidationErrors('nombre');
    }

    public function test_category_with_active_materials_cannot_be_deactivated(): void
    {
        $branch = $this->branch();
        $categoria = MaterialCategoria::factory()->create(['version' => 1]);
        $material = $this->material([
            'categoria_id' => $categoria->id,
            'activo' => true,
            'version' => 1,
        ]);
        $this->stock($material, $branch, 3);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/categorias/{$categoria->id}/desactivar", [
            'motivo' => 'Ya no se usa',
            'version' => 1,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'MATERIAL_CATEGORIA_CON_MATERIALES')
            ->assertJsonPath('active_materials_count', 1);

        $this->postJson("/api/inventario/materiales/{$material->id}/desactivar", [
            'motivo' => 'Se deja de vender',
            'version' => 1,
        ])->assertOk();

        $this->postJson("/api/inventario/materiales/categorias/{$categoria->id}/desactivar", [
            'motivo' => 'Ya no se usa',
            'version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactivo')
            ->assertJsonPath('data.version', 2);
    }

    public function test_category_requires_reason_and_delete_is_rejected(): void
    {
        $categoria = MaterialCategoria::factory()->create(['version' => 1]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/categorias/{$categoria->id}/desactivar", [
            'version' => 1,
        ])->assertStatus(422)->assertJsonPath('code', 'MOTIVO_REQUERIDO');

        $this->deleteJson("/api/inventario/materiales/categorias/{$categoria->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'MATERIAL_CATEGORIA_DELETE_NOT_ALLOWED');
    }

    public function test_category_counts_materials(): void
    {
        $branch = $this->branch();
        $categoria = MaterialCategoria::factory()->create(['nombre' => 'Categoría contada']);
        $this->material(['categoria_id' => $categoria->id, 'activo' => true]);
        $this->material(['categoria_id' => $categoria->id, 'activo' => false]);
        $this->actingAsSuperadmin();

        $this->getJson('/api/inventario/materiales/categorias?search=Categoría contada')
            ->assertOk()
            ->assertJsonPath('data.0.materiales_total_count', 2)
            ->assertJsonPath('data.0.materiales_activos_count', 1);
    }
}
