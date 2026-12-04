<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Events\CategoriaEstadoCambiado;
use App\Modules\Inventario\Exceptions\CategoriaConArticulosActivosException;
use App\Modules\Inventario\Exceptions\CategoriaEstadoSinCambiosException;
use App\Modules\Inventario\Exceptions\CategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\InventarioConcurrencyException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Rules\MotivoObligatorioRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * Activar o desactivar una categoría (10.1/RF-002).
 *
 * No se desactiva si tiene artículos activos (no dados de baja). El motivo
 * es obligatorio solo al desactivar.
 */
final class CambiarEstadoCategoriaAction
{
    public function __invoke(
        int $categoriaId,
        bool $targetStatus,
        ?string $motivo,
        int $expectedVersion,
        ?int $actorId,
        ?string $ip,
    ): CategoriaInventario {
        return DB::transaction(function () use (
            $categoriaId,
            $targetStatus,
            $motivo,
            $expectedVersion,
            $actorId,
            $ip,
        ): CategoriaInventario {
            $categoria = CategoriaInventario::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->first();

            if ($categoria === null) {
                throw new CategoriaNotFoundException($categoriaId);
            }

            if ((int) $categoria->version !== $expectedVersion) {
                throw new InventarioConcurrencyException('categoría');
            }

            if ((bool) $categoria->activo === $targetStatus) {
                throw new CategoriaEstadoSinCambiosException;
            }

            $reason = $targetStatus ? null : MotivoObligatorioRule::require(
                $motivo,
                'El motivo de la desactivación es obligatorio.',
            );

            if (! $targetStatus) {
                $activeArticles = ArticuloInventario::query()
                    ->where('categoria_id', $categoria->id)
                    ->where('estado', '<>', 'de_baja')
                    ->count();

                if ($activeArticles > 0) {
                    throw new CategoriaConArticulosActivosException(
                        (string) $categoria->nombre,
                        $activeArticles,
                    );
                }
            }

            $before = InventarioSnapshot::categoria($categoria);

            $categoria->activo = $targetStatus;
            $categoria->version = (int) $categoria->version + 1;
            $categoria->save();

            event(new CategoriaEstadoCambiado(
                categoriaId: $categoria->id,
                before: $before,
                after: InventarioSnapshot::categoria($categoria),
                activo: $targetStatus,
                motivo: $reason,
                actorId: $actorId,
                ip: $ip,
            ));

            return $categoria->refresh();
        });
    }
}
