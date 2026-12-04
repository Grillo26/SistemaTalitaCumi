<?php

namespace App\Modules\Inventario\Actions\MaterialesCategorias;

use App\Modules\Inventario\Events\MaterialCategoriaEstadoCambiado;
use App\Modules\Inventario\Exceptions\MaterialCategoriaConMaterialesException;
use App\Modules\Inventario\Exceptions\MaterialCategoriaEstadoSinCambiosException;
use App\Modules\Inventario\Exceptions\MaterialCategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Rules\MotivoObligatorioRule;
use App\Modules\Inventario\Support\MaterialSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * Activar o desactivar una categoría de materiales (10.2/RF-002).
 */
final class CambiarEstadoCategoriaMaterialAction
{
    public function __invoke(
        int $categoriaId,
        bool $targetStatus,
        ?string $motivo,
        int $expectedVersion,
        ?int $actorId,
        ?string $ip,
    ): MaterialCategoria {
        return DB::transaction(function () use (
            $categoriaId,
            $targetStatus,
            $motivo,
            $expectedVersion,
            $actorId,
            $ip,
        ): MaterialCategoria {
            $categoria = MaterialCategoria::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->first();

            if ($categoria === null) {
                throw new MaterialCategoriaNotFoundException($categoriaId);
            }

            if ((int) $categoria->version !== $expectedVersion) {
                throw new MaterialConcurrencyException('categoría');
            }

            if ((bool) $categoria->activo === $targetStatus) {
                throw new MaterialCategoriaEstadoSinCambiosException;
            }

            $reason = $targetStatus ? null : MotivoObligatorioRule::require(
                $motivo,
                'El motivo de la desactivación es obligatorio.',
            );

            if (! $targetStatus) {
                $activeMaterials = MaterialDidactico::query()
                    ->where('categoria_id', $categoria->id)
                    ->where('activo', true)
                    ->count();

                if ($activeMaterials > 0) {
                    throw new MaterialCategoriaConMaterialesException(
                        (string) $categoria->nombre,
                        $activeMaterials,
                    );
                }
            }

            $before = MaterialSnapshot::categoria($categoria);

            $categoria->activo = $targetStatus;
            $categoria->version = (int) $categoria->version + 1;
            $categoria->save();

            event(new MaterialCategoriaEstadoCambiado(
                categoriaId: $categoria->id,
                before: $before,
                after: MaterialSnapshot::categoria($categoria),
                activo: $targetStatus,
                motivo: $reason,
                actorId: $actorId,
                ip: $ip,
            ));

            return $categoria->refresh();
        });
    }
}
