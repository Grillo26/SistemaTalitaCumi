<?php

namespace Database\Seeders;

use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas de planes de cuotas (08.05/RF-014, RN-011).
 */
final class PlanCuotasAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        $acciones = [
            ['entidad' => 'plan_cuotas', 'accion' => 'CREAR', 'critico' => false, 'descripcion' => 'Creación de plan de cuotas'],
            ['entidad' => 'plan_cuotas', 'accion' => 'ACTUALIZAR', 'critico' => false, 'descripcion' => 'Modificación de plan de cuotas'],
            ['entidad' => 'plan_cuotas', 'accion' => 'ANULAR', 'critico' => true, 'descripcion' => 'Anulación de plan de cuotas'],
            ['entidad' => 'cuota', 'accion' => 'ANULAR', 'critico' => true, 'descripcion' => 'Anulación de cuota'],
            ['entidad' => 'cuota', 'accion' => 'IMPUTAR', 'critico' => false, 'descripcion' => 'Imputación de pago a cuota'],
            ['entidad' => 'cuota', 'accion' => 'REVERSAR', 'critico' => true, 'descripcion' => 'Reversión de imputación por anulación de pago'],
        ];

        foreach ($acciones as $accion) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => 'pagos',
                    'entidad' => $accion['entidad'],
                    'accion' => $accion['accion'],
                ],
                [
                    'critico' => $accion['critico'],
                    'activo' => true,
                    'descripcion' => $accion['descripcion'],
                ],
            );
        }
    }
}
