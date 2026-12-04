<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Organizacion\Models\Branch;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pacientes\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VentaMaterial>
 */
class VentaMaterialFactory extends Factory
{
    protected $model = VentaMaterial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sucursal_id' => Branch::factory(),
            'paciente_id' => Paciente::factory(),
            'tutor_id' => Tutor::factory(),
            'comprador_nombre' => null,
            'total' => fake()->randomFloat(2, 1, 500),
            'estado' => 'pagada',
            'fecha_venta' => now()->toDateString(),
            'grupo_pago_id' => Str::uuid()->toString(),
            'clave_idempotencia' => 'venta-'.Str::lower(Str::random(20)),
            'hash_solicitud' => hash('sha256', Str::random(32)),
            'usuario_id' => User::factory(),
        ];
    }
}
