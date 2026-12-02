<?php

namespace Database\Seeders;

use App\Modules\Pagos\Models\CajaGastoMotivo;
use Illuminate\Database\Seeder;

/**
 * Motivos iniciales de gastos menores (08.03/RF-005, RNF-011).
 *
 * Seeder idempotente: no pisa nombres ni estados ya configurados por el
 * cliente; solo crea los códigos faltantes.
 */
final class CajaGastoMotivoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['codigo' => 'limpieza', 'nombre' => 'Limpieza', 'orden' => 10],
            ['codigo' => 'movilidad', 'nombre' => 'Movilidad', 'orden' => 20],
            ['codigo' => 'insumos', 'nombre' => 'Insumos', 'orden' => 30],
            ['codigo' => 'otros', 'nombre' => 'Otros', 'orden' => 90],
        ] as $motivo) {
            CajaGastoMotivo::query()->firstOrCreate(
                ['codigo' => $motivo['codigo']],
                [
                    'nombre' => $motivo['nombre'],
                    'activo' => true,
                    'orden' => $motivo['orden'],
                ],
            );
        }
    }
}
