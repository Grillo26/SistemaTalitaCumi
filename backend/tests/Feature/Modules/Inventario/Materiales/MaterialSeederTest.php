<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Support\MaterialPermission;
use App\Modules\Seguridad\Models\AccionAuditada;
use Database\Seeders\MaterialesCategoriaSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class MaterialSeederTest extends MaterialesTestCase
{
    public function test_categories_are_seeded_idempotently(): void
    {
        foreach (['Cuadernillos', 'Libros', 'Juegos', 'Tarjetas', 'Otros'] as $nombre) {
            $this->assertDatabaseHas('material_categoria', ['nombre' => $nombre]);
        }

        $this->seed(MaterialesCategoriaSeeder::class);

        $this->assertSame(5, MaterialCategoria::query()->count());
    }

    public function test_permissions_are_created_and_assigned(): void
    {
        foreach (MaterialPermission::all() as $permission) {
            $this->assertTrue(Permission::query()->where('name', $permission)->exists());
        }

        $this->assertTrue(Role::findByName('superadmin', 'web')->hasAllPermissions(MaterialPermission::all()));
        $this->assertTrue(Role::findByName('administracion', 'web')->hasAllPermissions(MaterialPermission::all()));
        $this->assertTrue(Role::findByName('recepcion', 'web')->hasPermissionTo(MaterialPermission::VIEW));
        $this->assertFalse(Role::findByName('recepcion', 'web')->hasPermissionTo(MaterialPermission::CREATE));
    }

    public function test_audit_actions_are_seeded(): void
    {
        $this->assertTrue(AccionAuditada::query()
            ->where('modulo', 'inventario')
            ->where('entidad', 'material_didactico')
            ->where('accion', 'CAMBIAR_PRECIO')
            ->exists());

        $this->assertTrue(AccionAuditada::query()
            ->where('modulo', 'inventario')
            ->where('entidad', 'material_categoria')
            ->where('accion', 'DESACTIVAR')
            ->exists());
    }
}
