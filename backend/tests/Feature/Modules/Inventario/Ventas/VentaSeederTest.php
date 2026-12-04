<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use App\Modules\Inventario\Support\VentaPermission;
use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Seguridad\Models\AccionAuditada;
use Database\Seeders\VentasMotivoAnulacionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class VentaSeederTest extends VentasTestCase
{
    public function test_permissions_are_created_and_assigned(): void
    {
        foreach (VentaPermission::all() as $permission) {
            $this->assertTrue(Permission::query()->where('name', $permission)->exists());
        }

        $superadmin = Role::findByName('superadmin', 'web');
        $administracion = Role::findByName('administracion', 'web');
        $recepcion = Role::findByName('recepcion', 'web');

        $this->assertTrue($superadmin->hasAllPermissions(VentaPermission::all()));
        $this->assertTrue($administracion->hasAllPermissions(VentaPermission::all()));
        $this->assertTrue($recepcion->hasPermissionTo(VentaPermission::VIEW));
        $this->assertTrue($recepcion->hasPermissionTo(VentaPermission::CREATE));
        $this->assertFalse($recepcion->hasPermissionTo(VentaPermission::ANNUL));
        $this->assertFalse($recepcion->hasPermissionTo(VentaPermission::EXPORT));
    }

    public function test_audit_actions_are_seeded(): void
    {
        foreach (['REGISTRAR', 'ANULAR'] as $accion) {
            $this->assertTrue(AccionAuditada::query()
                ->where('modulo', 'inventario')
                ->where('entidad', 'venta_material')
                ->where('accion', $accion)
                ->exists());
        }

        $this->assertTrue((bool) AccionAuditada::query()
            ->where('modulo', 'inventario')
            ->where('entidad', 'venta_material')
            ->where('accion', 'ANULAR')
            ->value('critico'));
    }

    public function test_return_motive_is_seeded_idempotently(): void
    {
        $this->assertDatabaseHas('motivo_anulacion', ['codigo' => 'devolucion_material']);

        $this->seed(VentasMotivoAnulacionSeeder::class);

        $this->assertSame(
            1,
            MotivoAnulacion::query()->where('codigo', 'devolucion_material')->count(),
        );
    }
}
