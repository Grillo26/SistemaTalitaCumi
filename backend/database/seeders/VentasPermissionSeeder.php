<?php

namespace Database\Seeders;

use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\VentaPermission;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 10.3 — Venta de materiales.
 *
 * Recepción registra y consulta ventas de su sucursal; Administración además
 * anula y exporta; Superadmin todo.
 */
final class VentasPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (VentaPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(
            InventarioModule::MARCA_VENTAS,
            VentaPermission::all(),
        )) {
            Role::findByName('superadmin', 'web')->givePermissionTo(VentaPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(VentaPermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                VentaPermission::VIEW,
                VentaPermission::CREATE,
            ]);

            InitialPermissionMatrix::mark(InventarioModule::MARCA_VENTAS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
