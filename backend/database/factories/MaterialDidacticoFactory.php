<?php

namespace Database\Factories;

use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialDidactico>
 */
class MaterialDidacticoFactory extends Factory
{
    protected $model = MaterialDidactico::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'categoria_id' => MaterialCategoria::factory(),
            'nombre' => ucfirst(fake()->unique()->words(3, true)),
            'descripcion' => fake()->optional()->sentence(),
            'precio' => fake()->randomFloat(2, 1, 500),
            'stock_minimo' => 0,
            'activo' => true,
            'version' => 1,
        ];
    }
}
