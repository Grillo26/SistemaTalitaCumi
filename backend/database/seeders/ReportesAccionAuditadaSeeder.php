<?php

namespace Database\Seeders;

use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas de reportes (09.1/RF-014).
 */
final class ReportesAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'accion' => 'CONSULTAR',
                'critico' => false,
                'descripcion' => 'Generación o consulta de reporte de ingresos',
            ],
        ] as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => 'reportes',
                    'entidad' => 'reporte_ingresos',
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
