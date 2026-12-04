<?php

namespace Database\Seeders;

use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Reportes\Support\Vencimientos\VencimientoPermission;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 09.3.
 *
 * Recepción consulta los vencimientos de sus sucursales. Administración y
 * Superadmin además exportan.
 */
final class ReportesVencimientosPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (VencimientoPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(
            ReportesModule::MARCA_VENCIMIENTOS,
            VencimientoPermission::all(),
        )) {
            Role::findByName('superadmin', 'web')->givePermissionTo(VencimientoPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(VencimientoPermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                VencimientoPermission::VER,
            ]);

            InitialPermissionMatrix::mark(ReportesModule::MARCA_VENCIMIENTOS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
