<?php

namespace Tests\Feature\Modules\Inventario;

use App\Models\User;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Organizacion\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\FakeUserBranchAccessContract;
use Tests\TestCase;

abstract class InventarioTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function actingAsRole(string $role): User
    {
        $user = $this->userWithRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    protected function actingAsSuperadmin(): User
    {
        return $this->actingAsRole('superadmin');
    }

    protected function branch(bool $active = true): Branch
    {
        return Branch::factory()->create(['activo' => $active]);
    }

    protected function categoria(string $nombre = 'Limpieza'): CategoriaInventario
    {
        return CategoriaInventario::query()->where('nombre', $nombre)->firstOrFail();
    }

    protected function fakeAccessFor(User $user, array $branchIds): FakeUserBranchAccessContract
    {
        $access = new FakeUserBranchAccessContract;
        $access->accessibleByUser[$user->id] = $branchIds;
        $this->app->instance(UserBranchAccessContract::class, $access);

        return $access;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function articuloPayload(Branch $branch, array $overrides = []): array
    {
        return array_merge([
            'sucursal_id' => $branch->id,
            'categoria_id' => $this->categoria()->id,
            'nombre' => 'Escoba',
            'descripcion' => 'Escoba de cerdas suaves',
            'unidad' => 'unidad',
            'cantidad_inicial' => 5,
            'estado_inicial' => 'bueno',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function articulo(Branch $branch, array $overrides = []): ArticuloInventario
    {
        return ArticuloInventario::factory()->create(array_merge([
            'sucursal_id' => $branch->id,
            'categoria_id' => $this->categoria()->id,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function conteoPayload(array $overrides = []): array
    {
        return array_merge([
            'cantidad' => 4,
            'estado' => 'regular',
            'fecha' => now()->toDateString(),
            'observaciones' => 'Conteo de prueba',
            'version' => 1,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function bajaPayload(array $overrides = []): array
    {
        return array_merge([
            'motivo' => 'Artículo dañado sin reparación posible',
            'version' => 1,
        ], $overrides);
    }
}
