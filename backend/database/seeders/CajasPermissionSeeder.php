<?php

namespace Database\Seeders;

use App\Modules\Pagos\Support\Caja\CajaPermission;
use App\Modules\Pagos\Support\PagosModule;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 08.03.
 *
 * Matriz inicial: Recepción ve, abre, cierra, registra gastos y reimprime el
 * acta de su sucursal; Administración además reabre, anula gastos y exporta;
 * Superadmin todo. El alcance por sucursal se valida aparte.
 */
final class CajasPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (CajaPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(PagosModule::MARCA_CAJA, CajaPermission::all())) {
            Role::findByName('superadmin', 'web')->givePermissionTo(CajaPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(CajaPermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                CajaPermission::VIEW,
                CajaPermission::OPEN,
                CajaPermission::CLOSE,
                CajaPermission::GASTO_REGISTRAR,
                CajaPermission::ACTA_REIMPRIMIR,
            ]);

            InitialPermissionMatrix::mark(PagosModule::MARCA_CAJA);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
