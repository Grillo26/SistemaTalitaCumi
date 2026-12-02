<?php

namespace Database\Seeders;

use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas de caja (08.03/RF-016, RNF-012).
 *
 * El cierre con diferencia distinta de cero se marca crítico por fila,
 * aunque la acción base no lo sea.
 */
final class CajasAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['entidad' => 'caja', 'accion' => 'ABRIR', 'critico' => false, 'descripcion' => 'Apertura de caja'],
            ['entidad' => 'caja', 'accion' => 'CERRAR', 'critico' => false, 'descripcion' => 'Cierre de caja (diferencia distinta de cero: crítico)'],
            ['entidad' => 'caja', 'accion' => 'REABRIR', 'critico' => true, 'descripcion' => 'Reapertura autorizada de caja'],
            ['entidad' => 'caja', 'accion' => 'REIMPRIMIR_ACTA', 'critico' => false, 'descripcion' => 'Reimpresión de acta de cierre'],
            ['entidad' => 'gasto_caja', 'accion' => 'REGISTRAR_GASTO', 'critico' => false, 'descripcion' => 'Registro de gasto menor'],
            ['entidad' => 'gasto_caja', 'accion' => 'ANULAR_GASTO', 'critico' => true, 'descripcion' => 'Anulación de gasto menor'],
        ] as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => 'pagos',
                    'entidad' => $item['entidad'],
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
