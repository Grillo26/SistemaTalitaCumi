<?php

namespace Database\Seeders;

use App\Modules\Pagos\Models\MotivoAnulacion;
use Illuminate\Database\Seeder;

/**
 * Motivo de anulación específico de ventas de materiales (10.3/RF-009).
 *
 * Se separa de 08.04 para que el motivo exista recién cuando 10.3 está
 * habilitado. Idempotente: no pisa cambios del cliente.
 */
final class VentasMotivoAnulacionSeeder extends Seeder
{
    public function run(): void
    {
        MotivoAnulacion::query()->firstOrCreate(
            ['codigo' => 'devolucion_material'],
            [
                'nombre' => 'Devolución de material',
                'descripcion' => 'La familia devuelve el material vendido; se repone el stock.',
                'requiere_observacion' => false,
                'orden' => 7,
                'activo' => true,
            ],
        );
    }
}
