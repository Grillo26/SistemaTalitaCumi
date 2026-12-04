<?php

namespace Database\Seeders;

use App\Modules\Inventario\Models\MaterialCategoria;
use Illuminate\Database\Seeder;

/**
 * Categorías iniciales de materiales didácticos (10.2/RF-002).
 *
 * Idempotente: no reactiva categorías desactivadas desde la UI.
 */
final class MaterialesCategoriaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nombre' => 'Cuadernillos', 'descripcion' => 'Cuadernillos y material impreso'],
            ['nombre' => 'Libros', 'descripcion' => 'Libros y material de lectura'],
            ['nombre' => 'Juegos', 'descripcion' => 'Juegos y material lúdico'],
            ['nombre' => 'Tarjetas', 'descripcion' => 'Tarjetas y material de estimulación'],
            ['nombre' => 'Otros', 'descripcion' => 'Otros materiales didácticos'],
        ] as $categoria) {
            MaterialCategoria::query()->firstOrCreate(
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
