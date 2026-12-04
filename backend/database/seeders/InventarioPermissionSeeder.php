<?php

namespace Database\Seeders;

use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\InventarioPermission;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 10.1 — Inventario general.
 *
 * Matriz inicial: Recepción solo consulta; Administración registra, edita,
 * cuenta, da de baja, administra categorías y exporta; Superadmin todo.
 */
final class InventarioPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (InventarioPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(
            InventarioModule::MARCA_INICIALIZACION,
            InventarioPermission::all(),
        )) {
            Role::findByName('superadmin', 'web')->givePermissionTo(InventarioPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(InventarioPermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                InventarioPermission::VIEW,
            ]);

            InitialPermissionMatrix::mark(InventarioModule::MARCA_INICIALIZACION);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
