<?php

namespace Database\Seeders;

use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas de alertas de próximo pago (09.2/RF-014).
 */
final class ReportesAlertasAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'accion' => 'CONSULTAR',
                'critico' => false,
                'descripcion' => 'Consulta del panel de alertas de próximo pago',
            ],
            [
                'accion' => 'ATENDER',
                'critico' => false,
                'descripcion' => 'Marcado de una alerta como atendida',
            ],
            [
                'accion' => 'REVERTIR',
                'critico' => true,
                'descripcion' => 'Reversión de una atención de alerta',
            ],
            [
                'accion' => 'EXPORTAR',
                'critico' => true,
                'descripcion' => 'Exportación del panel de alertas de próximo pago',
            ],
        ] as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => ReportesModule::AUDIT_MODULE,
                    'entidad' => ReportesModule::ENTITY_ALERTAS,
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
