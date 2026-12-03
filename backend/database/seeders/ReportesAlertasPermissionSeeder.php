<?php

namespace Database\Seeders;

use App\Modules\Reportes\Support\Alertas\AlertaPermission;
use App\Modules\Reportes\Support\ReportesModule;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 09.2.
 *
 * Recepción consulta y marca atendidas. Administración y Superadmin además
 * revierten, exportan y configuran la ventana y el mensaje.
 */
final class ReportesAlertasPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AlertaPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(ReportesModule::MARCA_ALERTAS, AlertaPermission::all())) {
            Role::findByName('superadmin', 'web')->givePermissionTo(AlertaPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(AlertaPermission::all());

            Role::findByName('recepcion', 'web')->givePermissionTo([
                AlertaPermission::VER,
                AlertaPermission::ATENDER,
            ]);

            InitialPermissionMatrix::mark(ReportesModule::MARCA_ALERTAS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
