<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\CategoriaInventario;

final class CategoriaTest extends InventarioTestCase
{
    public function test_superadmin_creates_updates_and_lists_categories(): void
    {
        $this->actingAsSuperadmin();
        $user = auth()->user();

        $this->postJson('/api/inventario/general/categorias', [
            'nombre' => '  Jardinería  ',
            'descripcion' => 'Herramientas de jardín',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Jardinería')
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.version', 1);

        $categoria = CategoriaInventario::query()->where('nombre', 'Jardinería')->sole();

        $audit = BitacoraEntry::query()
            ->where('entidad', 'inventario_categoria')
            ->where('entidad_id', $categoria->id)
            ->sole();
        $this->assertSame('CREAR', $audit->accion);
        $this->assertSame($user->id, $audit->usuario_id);

        $this->patchJson("/api/inventario/general/categorias/{$categoria->id}", [
            'nombre' => 'Jardín',
            'descripcion' => 'Actualizada',
            'version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Jardín')
            ->assertJsonPath('data.version', 2);

        $this->getJson('/api/inventario/general/categorias?search=Jardín')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Jardín');
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/general/categorias', ['nombre' => 'Limpieza'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'CATEGORIA_DUPLICADA')
            ->assertJsonValidationErrors('nombre');
    }

    public function test_category_with_active_articles_cannot_be_deactivated(): void
    {
        $branch = $this->branch();
        $category = CategoriaInventario::factory()->create(['version' => 1]);
        $articulo = $this->articulo($branch, ['categoria_id' => $category->id, 'version' => 1]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/categorias/{$category->id}/desactivar", [
            'motivo' => 'Ya no se usa',
            'version' => 1,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CATEGORIA_CON_ARTICULOS_ACTIVOS')
            ->assertJsonPath('active_articles_count', 1);

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", $this->bajaPayload())
            ->assertOk();

        $this->postJson("/api/inventario/general/categorias/{$category->id}/desactivar", [
            'motivo' => 'Ya no se usa',
            'version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactivo')
            ->assertJsonPath('data.version', 2);
    }

    public function test_category_deactivation_requires_reason_and_activation_does_not(): void
    {
        $category = CategoriaInventario::factory()->create(['version' => 1]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/categorias/{$category->id}/desactivar", [
            'version' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'MOTIVO_REQUERIDO')
            ->assertJsonValidationErrors('motivo');

        $this->postJson("/api/inventario/general/categorias/{$category->id}/activar", [
            'version' => 1,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CATEGORIA_ESTADO_SIN_CAMBIOS');
    }

    public function test_category_delete_is_rejected_and_counts_are_exposed(): void
    {
        $branch = $this->branch();
        $category = CategoriaInventario::factory()->create(['version' => 1]);
        $this->articulo($branch, ['categoria_id' => $category->id]);
        $this->actingAsSuperadmin();

        $this->getJson("/api/inventario/general/categorias?search={$category->nombre}")
            ->assertOk()
            ->assertJsonPath('data.0.articulos_total_count', 1)
            ->assertJsonPath('data.0.articulos_activos_count', 1);

        $this->deleteJson("/api/inventario/general/categorias/{$category->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'CATEGORIA_DELETE_NOT_ALLOWED');
    }
}
