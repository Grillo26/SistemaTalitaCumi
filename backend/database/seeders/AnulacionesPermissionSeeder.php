<?php

namespace Database\Seeders;

use App\Modules\Pagos\Support\Anulaciones\AnulacionPermission;
use App\Modules\Pagos\Support\PagosModule;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 08.04 (RF-015, RN-003).
 *
 * Matriz inicial: Superadmin y Administración anulan, consultan y exportan;
 * Recepción no accede por defecto. La solicitud de anulación de Recepción es
 * un proceso externo al sistema.
 */
final class AnulacionesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AnulacionPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(PagosModule::MARCA_ANULACIONES, AnulacionPermission::all())) {
            Role::findByName('superadmin', 'web')->givePermissionTo(AnulacionPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(AnulacionPermission::all());

            InitialPermissionMatrix::mark(PagosModule::MARCA_ANULACIONES);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
