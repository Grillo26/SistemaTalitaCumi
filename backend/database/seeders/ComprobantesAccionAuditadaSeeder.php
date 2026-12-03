<?php

namespace Database\Seeders;

use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas de comprobantes (08.02/RF-007, RNF-012).
 */
final class ComprobantesAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['accion' => 'EMITIR', 'critico' => false, 'descripcion' => 'Emisión de comprobante'],
            ['accion' => 'REIMPRIMIR', 'critico' => false, 'descripcion' => 'Reimpresión de comprobante'],
            ['accion' => 'EMITIR_ANULACION', 'critico' => true, 'descripcion' => 'Emisión de comprobante de anulación'],
        ] as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => 'pagos',
                    'entidad' => 'comprobante',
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
