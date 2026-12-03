<?php

namespace Database\Seeders;

use App\Modules\Pagos\Support\ComprobantePermission;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 08.02.
 *
 * Recepción ve/busca/reimprime; Administración además lista y exporta lote.
 */
final class ComprobantesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (ComprobantePermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign('pagos.comprobantes', ComprobantePermission::all())) {
            Role::findByName('superadmin', 'web')->givePermissionTo(ComprobantePermission::all());

            Role::findByName('administracion', 'web')->givePermissionTo(ComprobantePermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                ComprobantePermission::VIEW,
                ComprobantePermission::REPRINT,
            ]);

            InitialPermissionMatrix::mark('pagos.comprobantes');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
