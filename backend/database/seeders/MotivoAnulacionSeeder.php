<?php

namespace Database\Seeders;

use App\Modules\Pagos\Models\MotivoAnulacion;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de motivos de anulación (08.04/RF-002, RNF-011).
 *
 * Idempotente: no pisa nombres, orden ni banderas si el cliente ya los cambió.
 * `otro` exige observaciones (PROPUESTO - VALIDAR). `devolucion_material` se
 * siembra en `VentasMotivoAnulacionSeeder` cuando 10.3 está habilitado.
 */
final class MotivoAnulacionSeeder extends Seeder
{
    public function run(): void
    {
        $motivos = [
            ['codigo' => 'error_monto', 'nombre' => 'Error de monto', 'descripcion' => 'El monto cobrado no coincide con el importe correcto.', 'requiere_observacion' => false, 'orden' => 1],
            ['codigo' => 'error_medio', 'nombre' => 'Error de medio de pago', 'descripcion' => 'El pago se registró con un medio distinto al utilizado.', 'requiere_observacion' => false, 'orden' => 2],
            ['codigo' => 'cobro_duplicado', 'nombre' => 'Cobro duplicado', 'descripcion' => 'Se registró el mismo cobro dos veces.', 'requiere_observacion' => false, 'orden' => 3],
            ['codigo' => 'qr_no_acreditado', 'nombre' => 'QR no acreditado', 'descripcion' => 'El pago por QR no se acreditó en la cuenta del centro.', 'requiere_observacion' => false, 'orden' => 4],
            ['codigo' => 'cheque_sin_fondo', 'nombre' => 'Cheque sin fondo', 'descripcion' => 'El cheque no pudo hacerse efectivo. 08.01 no tiene medio cheque; se conserva la causal.', 'requiere_observacion' => false, 'orden' => 5],
            ['codigo' => 'otro', 'nombre' => 'Otro', 'descripcion' => 'Otra causal; exige detallar el motivo en observaciones.', 'requiere_observacion' => true, 'orden' => 6],
        ];

        foreach ($motivos as $motivo) {
            MotivoAnulacion::query()->firstOrCreate(
                ['codigo' => $motivo['codigo']],
                $motivo + ['activo' => true],
            );
        }
    }
}
