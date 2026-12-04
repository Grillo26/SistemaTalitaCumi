<?php

namespace Database\Factories;

use App\Modules\Inventario\Models\MaterialCategoria;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialCategoria>
 */
class MaterialCategoriaFactory extends Factory
{
    protected $model = MaterialCategoria::class;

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
