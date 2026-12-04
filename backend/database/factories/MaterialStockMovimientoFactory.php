<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialStockMovimiento;
use App\Modules\Organizacion\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialStockMovimiento>
 */
class MaterialStockMovimientoFactory extends Factory
{
    protected $model = MaterialStockMovimiento::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $anterior = fake()->numberBetween(0, 20);
        $cantidad = fake()->numberBetween(1, 10);

        return [
            'material_id' => MaterialDidactico::factory(),
            'sucursal_id' => Branch::factory(),
            'tipo' => 'ajuste',
            'cantidad' => $cantidad,
            'stock_anterior' => $anterior,
            'stock_nuevo' => $anterior + $cantidad,
            'motivo' => 'Ajuste de prueba',
            'referencia_tipo' => null,
            'referencia_id' => null,
            'usuario_id' => User::factory(),
        ];
    }
}
