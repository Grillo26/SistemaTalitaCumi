<?php

namespace Database\Seeders;

use App\Modules\Reportes\Support\ReportePermission;
use App\Modules\Reportes\Support\ReportesModule;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 09.1.
 *
 * Matriz inicial: Superadmin y Administración acceden a diario, semanal, rango
 * y consolidado. Recepción solo diario de sus sucursales y exportación.
 */
final class ReportesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (ReportePermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(ReportesModule::MARCA_INGRESOS, ReportePermission::all())) {
            Role::findByName('superadmin', 'web')->givePermissionTo(ReportePermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(ReportePermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                ReportePermission::VER,
                ReportePermission::EXPORT,
            ]);

            InitialPermissionMatrix::mark(ReportesModule::MARCA_INGRESOS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
