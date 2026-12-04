<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Models\ConteoInventario;
use Illuminate\Support\Facades\DB;

final class ArticuloTest extends InventarioTestCase
{
    public function test_superadmin_creates_article_with_initial_count_and_audit(): void
    {
        $branch = $this->branch();
        $user = $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($branch))
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Escoba')
            ->assertJsonPath('data.cantidad', 5)
            ->assertJsonPath('data.estado', 'bueno')
            ->assertJsonPath('data.categoria.nombre', 'Limpieza')
            ->assertJsonPath('data.version', 1);

        $articulo = ArticuloInventario::query()->where('nombre', 'Escoba')->sole();

        $this->assertDatabaseHas('inventario_general', [
            'id' => $articulo->id,
            'sucursal_id' => $branch->id,
            'cantidad' => 5,
            'estado' => 'bueno',
        ]);

        $this->assertDatabaseHas('inventario_conteo', [
            'articulo_id' => $articulo->id,
            'cantidad' => 5,
            'estado' => 'bueno',
            'observaciones' => 'Conteo inicial',
            'usuario_id' => $user->id,
        ]);

        $audit = BitacoraEntry::query()
            ->where('entidad', 'inventario_general')
            ->where('entidad_id', $articulo->id)
            ->sole();

        $this->assertSame('CREAR', $audit->accion);
        $this->assertSame($user->id, $audit->usuario_id);
        $this->assertSame($branch->id, $audit->sucursal_id);
        $this->assertArrayHasKey('conteo_inicial', $audit->datos_nuevos);
    }

    public function test_duplicate_name_in_same_branch_is_rejected(): void
    {
        $branch = $this->branch();
        $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($branch))
            ->assertCreated();

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($branch, [
            'nombre' => ' escoba ',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'ARTICULO_DUPLICADO')
            ->assertJsonValidationErrors('nombre');
    }

    public function test_inactive_category_and_inactive_branch_are_rejected(): void
    {
        $branch = $this->branch();
        $inactiveCategory = CategoriaInventario::factory()->create(['activo' => false]);
        $inactiveBranch = $this->branch(false);
        $this->actingAsSuperadmin();

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($branch, [
            'categoria_id' => $inactiveCategory->id,
        ]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'CATEGORIA_INACTIVA')
            ->assertJsonValidationErrors('categoria_id');

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($inactiveBranch))
            ->assertStatus(409)
            ->assertJsonPath('code', 'BRANCH_INACTIVE');
    }

    public function test_list_filters_search_summary_and_pagination(): void
    {
        $branch = $this->branch();
        $otherBranch = $this->branch();
        $otherCategory = CategoriaInventario::factory()->create(['nombre' => 'Herramientas']);

        $this->articulo($branch, ['nombre' => 'Escoba', 'cantidad' => 0, 'estado' => 'bueno']);
        $this->articulo($branch, ['nombre' => 'Trapeador', 'cantidad' => 2, 'estado' => 'danado']);
        $this->articulo($branch, ['nombre' => 'Silla rota', 'cantidad' => 0, 'estado' => 'de_baja']);
        $this->articulo($otherBranch, [
            'nombre' => 'Mesa',
            'cantidad' => 4,
            'estado' => 'bueno',
            'categoria_id' => $otherCategory->id,
        ]);

        $this->actingAsSuperadmin();

        $this->getJson('/api/inventario/general/articulos')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('resumen.total', 4)
            ->assertJsonPath('resumen.faltantes', 2)
            ->assertJsonPath('resumen.sin_stock', 1)
            ->assertJsonPath('resumen.danados', 1)
            ->assertJsonPath('resumen.de_baja', 1);

        $this->getJson('/api/inventario/general/articulos?faltantes=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/inventario/general/articulos?estado=de_baja')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Silla rota');

        $this->getJson('/api/inventario/general/articulos?search=Trapeador')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Trapeador');

        $this->getJson('/api/inventario/general/articulos?categoria_id='.$otherCategory->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Mesa');

        $this->getJson('/api/inventario/general/articulos?sucursal_id='.$branch->id)
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/inventario/general/articulos?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_administracion_can_view_and_update_descriptive_fields(): void
    {
        $branch = $this->branch();
        $category = $this->categoria();
        $articulo = $this->articulo($branch, [
            'nombre' => 'Escoba vieja',
            'version' => 1,
        ]);

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, [$branch->id]);

        ConteoInventario::factory()->create([
            'articulo_id' => $articulo->id,
            'usuario_id' => $user->id,
            'cantidad' => 5,
            'estado' => 'bueno',
        ]);

        $this->getJson("/api/inventario/general/articulos/{$articulo->id}")
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Escoba vieja');

        $this->patchJson("/api/inventario/general/articulos/{$articulo->id}", [
            'nombre' => 'Escoba nueva',
            'categoria_id' => $category->id,
            'descripcion' => 'Actualizada',
            'unidad' => 'unidad',
            'version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Escoba nueva')
            ->assertJsonPath('data.descripcion', 'Actualizada')
            ->assertJsonPath('data.version', 2);

        $this->assertSame(1, DB::table('inventario_conteo')->where('articulo_id', $articulo->id)->count());
    }

    public function test_update_rejects_quantity_state_sucursal_version_conflict_and_de_baja(): void
    {
        $branch = $this->branch();
        $category = $this->categoria();
        $articulo = $this->articulo($branch, ['version' => 1]);
        $baja = $this->articulo($branch, ['estado' => 'de_baja', 'version' => 1, 'nombre' => 'Silla']);
        $this->actingAsSuperadmin();

        $this->patchJson("/api/inventario/general/articulos/{$articulo->id}", [
            'nombre' => 'Escoba',
            'categoria_id' => $category->id,
            'cantidad' => 3,
            'version' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('cantidad');

        $this->patchJson("/api/inventario/general/articulos/{$articulo->id}", [
            'nombre' => 'Escoba',
            'categoria_id' => $category->id,
            'version' => 99,
        ])->assertStatus(409)->assertJsonPath('code', 'INVENTARIO_VERSION_CONFLICTO');

        $this->patchJson("/api/inventario/general/articulos/{$baja->id}", [
            'nombre' => 'Silla',
            'categoria_id' => $category->id,
            'version' => 1,
        ])->assertStatus(409)->assertJsonPath('code', 'ARTICULO_DE_BAJA');
    }

    public function test_scope_is_enforced_and_delete_is_rejected(): void
    {
        $branch = $this->branch();
        $otherBranch = $this->branch();
        $articulo = $this->articulo($branch);
        $other = $this->articulo($otherBranch, ['nombre' => 'Mesa']);

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->getJson("/api/inventario/general/articulos/{$articulo->id}")->assertOk();
        $this->getJson("/api/inventario/general/articulos/{$other->id}")->assertForbidden();

        $this->getJson('/api/inventario/general/articulos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $articulo->id);

        $this->deleteJson("/api/inventario/general/articulos/{$articulo->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'ARTICULO_DELETE_NOT_ALLOWED');

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($otherBranch, [
            'nombre' => 'Otro artículo',
        ]))->assertForbidden();
    }

    public function test_fail_closed_without_branch_assignment(): void
    {
        $branch = $this->branch();
        $this->articulo($branch);

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, []);

        $this->getJson('/api/inventario/general/articulos')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('resumen.total', 0);

        $this->postJson('/api/inventario/general/articulos', $this->articuloPayload($branch, [
            'nombre' => 'Sin acceso',
        ]))->assertForbidden();
    }
}
