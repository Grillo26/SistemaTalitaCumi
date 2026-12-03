<?php

namespace Database\Seeders;

use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acción auditada de anulación de pago (08.04/RF-009, RN-011, RNF-012).
 *
 * La anulación es crítica. El comprobante de anulación ya se registra como
 * `EMITIR_ANULACION` por el seeder de 08.02.
 */
final class AnulacionesAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        AccionAuditada::query()->firstOrCreate(
            [
                'modulo' => 'pagos',
                'entidad' => 'pago',
                'accion' => 'ANULAR',
            ],
            [
                'critico' => true,
                'activo' => true,
                'descripcion' => 'Anulación de pago con motivo, saldo y caja (08.04)',
            ],
        );
    }
}
