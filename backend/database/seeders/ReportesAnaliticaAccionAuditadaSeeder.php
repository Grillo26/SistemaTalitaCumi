<?php

namespace Database\Seeders;

use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas del reporte analítico (09.4/RF-013).
 */
final class ReportesAnaliticaAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'accion' => 'CONSULTAR',
                'critico' => false,
                'descripcion' => 'Consulta del reporte analítico por servicio, profesional y sucursal',
            ],
            [
                'accion' => 'EXPORTAR',
                'critico' => true,
                'descripcion' => 'Exportación del reporte analítico',
            ],
        ] as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => ReportesModule::AUDIT_MODULE,
                    'entidad' => ReportesModule::ENTITY_ANALITICA,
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
