<?php

namespace Database\Seeders;

use App\Modules\Inventario\Models\CategoriaInventario;
use Illuminate\Database\Seeder;

/**
 * Categorías iniciales del inventario general (10.1/RF-002).
 *
 * Idempotente: no reactiva categorías desactivadas desde la UI.
 */
final class InventarioCategoriaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nombre' => 'Limpieza', 'descripcion' => 'Insumos y artículos de limpieza'],
            ['nombre' => 'Mobiliario', 'descripcion' => 'Muebles y equipamiento de ambientes'],
            ['nombre' => 'Equipos', 'descripcion' => 'Equipos y dispositivos de uso interno'],
            ['nombre' => 'Otros', 'descripcion' => 'Otros bienes de uso interno'],
        ] as $categoria) {
            CategoriaInventario::query()->firstOrCreate(
                ['nombre' => $categoria['nombre']],
                [
                    'descripcion' => $categoria['descripcion'],
                    'activo' => true,
                    'version' => 1,
                ],
            );
        }
    }
}
