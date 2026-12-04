<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\ConteoInventario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConteoInventario>
 */
class ConteoInventarioFactory extends Factory
{
    protected $model = ConteoInventario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'articulo_id' => ArticuloInventario::factory(),
            'cantidad' => fake()->numberBetween(0, 20),
            'estado' => 'bueno',
            'fecha' => now()->toDateString(),
            'observaciones' => fake()->optional()->sentence(),
            'motivo' => null,
            'usuario_id' => User::factory(),
        ];
    }
}
