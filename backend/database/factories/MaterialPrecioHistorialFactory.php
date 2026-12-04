<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialPrecioHistorial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialPrecioHistorial>
 */
class MaterialPrecioHistorialFactory extends Factory
{
    protected $model = MaterialPrecioHistorial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'material_id' => MaterialDidactico::factory(),
            'precio_anterior' => null,
            'precio_nuevo' => fake()->randomFloat(2, 1, 500),
            'vigente_desde' => now()->toDateString(),
            'motivo' => null,
            'usuario_id' => User::factory(),
        ];
    }
}
