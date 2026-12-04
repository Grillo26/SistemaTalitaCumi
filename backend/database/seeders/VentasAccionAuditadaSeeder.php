<?php

namespace Database\Seeders;

use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\VentaAuditAction;
use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas del submódulo 10.3 (10.3/RF-013).
 */
final class VentasAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'accion' => VentaAuditAction::REGISTER,
                'critico' => false,
                'descripcion' => 'Registro de venta de materiales',
            ],
            [
                'accion' => VentaAuditAction::ANNUL,
                'critico' => true,
                'descripcion' => 'Anulación de venta de materiales con reposición de stock',
            ],
        ] as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => InventarioModule::AUDIT_MODULE,
                    'entidad' => InventarioModule::ENTITY_VENTA,
                    'accion' => $item['accion'],
                ],
                [
                    'critico' => $item['critico'],
                    'activo' => true,
                    'descripcion' => $item['descripcion'],
                ],
            );
        }
    }
}
