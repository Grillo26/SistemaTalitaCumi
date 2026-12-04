<?php

namespace Database\Factories;

use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Models\VentaMaterialDetalle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VentaMaterialDetalle>
 */
class VentaMaterialDetalleFactory extends Factory
{
    protected $model = VentaMaterialDetalle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $precio = fake()->randomFloat(2, 1, 500);
        $cantidad = fake()->numberBetween(1, 5);

        return [
            'venta_material_id' => VentaMaterial::factory(),
            'material_id' => MaterialDidactico::factory(),
            'nombre_snapshot' => ucfirst(fake()->words(3, true)),
            'precio_unitario' => $precio,
            'cantidad' => $cantidad,
            'subtotal' => number_format($precio * $cantidad, 2, '.', ''),
        ];
    }
}
