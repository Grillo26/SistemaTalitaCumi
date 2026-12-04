<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Support\InventarioPermission;
use App\Modules\Seguridad\Models\AccionAuditada;
use Database\Seeders\InventarioCategoriaSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class InventarioSeederTest extends InventarioTestCase
{
    public function test_categories_seeded_are_idempotent(): void
    {
        $this->assertDatabaseHas('inventario_categoria', ['nombre' => 'Limpieza']);
        $this->assertDatabaseHas('inventario_categoria', ['nombre' => 'Mobiliario']);
        $this->assertDatabaseHas('inventario_categoria', ['nombre' => 'Equipos']);
        $this->assertDatabaseHas('inventario_categoria', ['nombre' => 'Otros']);

        $this->seed(InventarioCategoriaSeeder::class);

        $this->assertSame(4, CategoriaInventario::query()->count());
    }

    public function test_permissions_are_created_and_assigned(): void
    {
        foreach (InventarioPermission::all() as $permission) {
            $this->assertTrue(Permission::query()->where('name', $permission)->exists());
        }

        $superadmin = Role::findByName('superadmin', 'web');
        $administracion = Role::findByName('administracion', 'web');
        $recepcion = Role::findByName('recepcion', 'web');

        $this->assertTrue($superadmin->hasAllPermissions(InventarioPermission::all()));
        $this->assertTrue($administracion->hasAllPermissions(InventarioPermission::all()));
        $this->assertTrue($recepcion->hasPermissionTo(InventarioPermission::VIEW));
        $this->assertFalse($recepcion->hasPermissionTo(InventarioPermission::CREATE));
    }

    public function test_audit_actions_are_seeded(): void
    {
        $this->assertTrue(AccionAuditada::query()
            ->where('modulo', 'inventario')
            ->where('entidad', 'inventario_general')
            ->where('accion', 'BAJA')
            ->exists());

        $this->assertTrue(AccionAuditada::query()
            ->where('modulo', 'inventario')
            ->where('entidad', 'inventario_categoria')
            ->where('accion', 'DESACTIVAR')
            ->exists());
    }
}
