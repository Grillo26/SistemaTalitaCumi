<?php

namespace Database\Seeders;

use App\Modules\Pagos\Support\PagosModule;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Database\Seeders\Support\InitialPermissionMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del submódulo 08.05 (RF-015, RN-010).
 *
 * Recepción consulta y registra pagos con `pago.registrar`; no crea, edita,
 * anula ni exporta planes. Administración y Superadmin tienen la matriz
 * completa.
 */
final class PlanCuotasPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PlanCuotasPermission::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        if (InitialPermissionMatrix::shouldAssign(PagosModule::MARCA_PLAN_CUOTAS, PlanCuotasPermission::all())) {
            Role::findByName('superadmin', 'web')->givePermissionTo(PlanCuotasPermission::all());
            Role::findByName('administracion', 'web')->givePermissionTo(PlanCuotasPermission::all());
            Role::findByName('recepcion', 'web')->givePermissionTo([
                PlanCuotasPermission::VIEW,
            ]);

            InitialPermissionMatrix::mark(PagosModule::MARCA_PLAN_CUOTAS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
