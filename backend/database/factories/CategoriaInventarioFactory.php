<?php

namespace Database\Factories;

use App\Modules\Inventario\Models\CategoriaInventario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoriaInventario>
 */
class CategoriaInventarioFactory extends Factory
{
    protected $model = CategoriaInventario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => ucfirst(fake()->unique()->words(2, true)),
            'descripcion' => fake()->optional()->sentence(),
            'activo' => true,
            'version' => 1,
        ];
    }
}
