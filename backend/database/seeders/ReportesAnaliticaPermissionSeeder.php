<?php

namespace Database\Seeders;

use App\Modules\Reportes\Support\Analitica\AnaliticaPermission;
use App\Modules\Reportes\Support\ReportesModule;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 09.4.
 *
 * Recepción no accede a los reportes analíticos. Administración y Superadmin
 * consultan y exportan según su alcance de sucursales.
 */
final class ReportesAnaliticaPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AnaliticaPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(
            ReportesModule::MARCA_ANALITICA,
            AnaliticaPermission::all(),
        )) {
            Role::findByName('superadmin', 'web')->givePermissionTo(AnaliticaPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(AnaliticaPermission::all());

            InitialPermissionMatrix::mark(ReportesModule::MARCA_ANALITICA);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
