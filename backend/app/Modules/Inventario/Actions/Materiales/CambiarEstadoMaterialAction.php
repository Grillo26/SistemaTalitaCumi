<?php

namespace App\Modules\Inventario\Actions\Materiales;

use App\Modules\Inventario\Events\MaterialEstadoCambiado;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Exceptions\MaterialEstadoSinCambiosException;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Rules\MotivoObligatorioRule;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\MaterialSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * Activar o inactivar un material (10.2/RF-007, RN-006).
 */
final class CambiarEstadoMaterialAction
{
    public function __construct(private readonly MaterialBranchScope $scope) {}

    public function __invoke(
        int $materialId,
        bool $targetStatus,
        ?string $motivo,
        int $expectedVersion,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): MaterialDidactico {
        $this->scope->assertTieneAlcance($actorId, $hasGlobalScope);

        return DB::transaction(function () use (
            $materialId,
            $targetStatus,
            $motivo,
            $expectedVersion,
            $actorId,
            $ip,
        ): MaterialDidactico {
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

            if ((bool) $material->activo === $targetStatus) {
                throw new MaterialEstadoSinCambiosException;
            }

            $reason = $targetStatus
                ? null
                : MotivoObligatorioRule::require($motivo, 'El motivo de la inactivación es obligatorio.');

            $before = MaterialSnapshot::material($material);

            $material->activo = $targetStatus;
            $material->version = (int) $material->version + 1;
            $material->save();

            $material->load('categoria');

            event(new MaterialEstadoCambiado(
                materialId: $material->id,
                before: $before,
                after: MaterialSnapshot::material($material),
                activo: $targetStatus,
                motivo: $reason,
                actorId: $actorId,
                ip: $ip,
            ));

            return $material->fresh(['categoria', 'stocks.sucursal']);
        });
    }
}
