<?php

namespace Database\Seeders;

use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\MaterialPermission;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 10.2 — Catálogo de materiales.
 *
 * Recepción consulta el catálogo; Administración administra; Superadmin todo.
 */
final class MaterialesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (MaterialPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(
            InventarioModule::MARCA_MATERIALES,
            MaterialPermission::all(),
        )) {
            Role::findByName('superadmin', 'web')->givePermissionTo(MaterialPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(MaterialPermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                MaterialPermission::VIEW,
            ]);

            InitialPermissionMatrix::mark(InventarioModule::MARCA_MATERIALES);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
