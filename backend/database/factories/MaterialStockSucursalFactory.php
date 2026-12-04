<?php

namespace Database\Factories;

use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialStockSucursal;
use App\Modules\Organizacion\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialStockSucursal>
 */
class MaterialStockSucursalFactory extends Factory
{
    protected $model = MaterialStockSucursal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'material_id' => MaterialDidactico::factory(),
            'sucursal_id' => Branch::factory(),
            'stock' => fake()->numberBetween(0, 50),
            'version' => 1,
        ];
    }
}
