<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use App\Modules\Inventario\Models\MaterialStockSucursal;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pacientes\Models\PacienteTutor;
use App\Modules\Pacientes\Models\Tutor;
use App\Modules\Pagos\Models\MotivoAnulacion;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Modules\Inventario\Materiales\MaterialesTestCase;

/**
 * Base de pruebas de ventas de materiales (10.3).
 */
abstract class VentasTestCase extends MaterialesTestCase
{
    /**
     * @return array<string, mixed>
     */
    protected function escenarioVenta(
        string $role = 'recepcion',
        int $stock = 10,
        string $precio = '25.50',
    ): array {
        $branch = $this->branch();
        $user = $this->actingAsRole($role);
        $this->fakeAccessFor($user, [$branch->id]);

        $paciente = Paciente::factory()->create([
            'sucursal_registro_id' => $branch->id,
            'estado' => 'activo',
        ]);
        $tutor = Tutor::factory()->create([
            'sucursal_registro_id' => $branch->id,
            'activo' => true,
        ]);
        PacienteTutor::query()->create([
            'paciente_id' => $paciente->id,
            'tutor_id' => $tutor->id,
            'parentesco_id' => null,
            'es_principal' => true,
        ]);

        $material = $this->material(['precio' => $precio]);
        $this->stock($material, $branch, $stock);

        return compact('branch', 'user', 'paciente', 'tutor', 'material');
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payloadVenta(array $escenario, array $overrides = []): array
    {
        return array_merge([
            'sucursal_id' => $escenario['branch']->id,
            'paciente_id' => $escenario['paciente']->id,
            'tutor_id' => $escenario['tutor']->id,
            'comprador_nombre' => null,
            'medio_pago' => 'efectivo',
            'clave_idempotencia' => 'venta-'.Str::lower(Str::random(20)),
            'items' => [[
                'material_id' => $escenario['material']->id,
                'cantidad' => 2,
            ]],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    protected function registrarVenta(array $escenario, array $overrides = []): TestResponse
    {
        return $this->postJson('/api/inventario/ventas', $this->payloadVenta($escenario, $overrides));
    }

    protected function stockActual(int $materialId, int $sucursalId): int
    {
        return (int) MaterialStockSucursal::query()
            ->where('material_id', $materialId)
            ->where('sucursal_id', $sucursalId)
            ->value('stock');
    }

    protected function venta(int $id): VentaMaterial
    {
        return VentaMaterial::query()
            ->with(['detalles', 'pagos'])
            ->findOrFail($id);
    }

    /**
     * @return array{paciente:Paciente, tutor:Tutor}
     */
    protected function pacienteConTutor($branch): array
    {
        $paciente = Paciente::factory()->create([
            'sucursal_registro_id' => $branch->id,
            'estado' => 'activo',
        ]);
        $tutor = Tutor::factory()->create([
            'sucursal_registro_id' => $branch->id,
            'activo' => true,
        ]);
        PacienteTutor::query()->create([
            'paciente_id' => $paciente->id,
            'tutor_id' => $tutor->id,
            'parentesco_id' => null,
            'es_principal' => true,
        ]);

        return ['paciente' => $paciente, 'tutor' => $tutor];
    }

    protected function motivo(string $codigo): int
    {
        return (int) MotivoAnulacion::query()->where('codigo', $codigo)->value('id');
    }

    protected function previewAnulacion(int $ventaId): TestResponse
    {
        return $this->getJson('/api/inventario/ventas/'.$ventaId.'/anulacion');
    }

    protected function anularVenta(
        int $ventaId,
        string $motivoCodigo = 'devolucion_material',
        ?string $observaciones = null,
        ?string $hash = null,
    ): TestResponse {
        $hash ??= $this->previewAnulacion($ventaId)->assertOk()->json('data.efecto_hash');

        return $this->postJson('/api/inventario/ventas/'.$ventaId.'/anulacion', [
            'motivo_id' => $this->motivo($motivoCodigo),
            'observaciones' => $observaciones,
            'efecto_hash' => $hash,
        ]);
    }
}
