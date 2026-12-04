<?php

namespace Database\Factories;

use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Organizacion\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticuloInventario>
 */
class ArticuloInventarioFactory extends Factory
{
    protected $model = ArticuloInventario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cantidad = fake()->numberBetween(0, 20);

        return [
            'sucursal_id' => Branch::factory(),
            'categoria_id' => CategoriaInventario::factory(),
            'nombre' => ucfirst(fake()->unique()->words(3, true)),
            'descripcion' => fake()->optional()->sentence(),
            'unidad' => 'unidad',
            'cantidad' => $cantidad,
            'estado' => 'bueno',
            'ultimo_conteo' => now()->toDateString(),
            'version' => 1,
        ];
    }
}
