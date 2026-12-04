<?php

namespace App\Modules\Inventario\Actions\Materiales;

use App\Modules\Inventario\Events\MaterialPrecioActualizado;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Exceptions\PrecioSinCambiosException;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialPrecioHistorial;
use App\Modules\Inventario\Rules\FechaPrecioRule;
use App\Modules\Inventario\Rules\PrecioMaterialRule;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\MaterialSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * Actualizar el precio vigente y conservar el anterior en historial
 * (10.2/RF-004, CU-02, RN-002).
 */
final class ActualizarPrecioMaterialAction
{
    public function __construct(private readonly MaterialBranchScope $scope) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{material: MaterialDidactico, historial: MaterialPrecioHistorial}
     */
    public function __invoke(
        int $materialId,
        array $attributes,
        int $expectedVersion,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): array {
        $this->scope->assertTieneAlcance($actorId, $hasGlobalScope);

        return DB::transaction(function () use (
            $materialId,
            $attributes,
            $expectedVersion,
            $actorId,
            $ip,
        ): array {
            $material = MaterialDidactico::query()
                ->whereKey($materialId)
                ->lockForUpdate()
                ->first();

            if ($material === null) {
                throw new MaterialNotFoundException($materialId);
            }

            if ((int) $material->version !== $expectedVersion) {
                throw new MaterialConcurrencyException('material');
            }

            $precio = PrecioMaterialRule::normalizar($attributes['precio'] ?? null);
            $vigenteDesde = FechaPrecioRule::assertValida((string) ($attributes['vigente_desde'] ?? ''));
            $motivo = $this->nullableString($attributes['motivo'] ?? null);

            if (bccomp($precio, (string) $material->precio, 2) === 0) {
                throw new PrecioSinCambiosException;
            }

            $before = MaterialSnapshot::material($material);

            $historial = MaterialPrecioHistorial::query()->create([
                'material_id' => $material->id,
                'precio_anterior' => (string) $material->precio,
                'precio_nuevo' => $precio,
                'vigente_desde' => $vigenteDesde,
                'motivo' => $motivo,
                'usuario_id' => $actorId,
            ]);

            $material->precio = $precio;
            $material->version = (int) $material->version + 1;
            $material->save();

            $material->load('categoria');
            $historial->load('usuario');

            event(new MaterialPrecioActualizado(
                materialId: $material->id,
                before: $before,
                after: MaterialSnapshot::material($material),
                historial: MaterialSnapshot::precio($historial),
                actorId: $actorId,
                ip: $ip,
            ));

            return [
                'material' => $material->fresh(['categoria', 'stocks.sucursal']),
                'historial' => $historial->fresh('usuario'),
            ];
        });
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
