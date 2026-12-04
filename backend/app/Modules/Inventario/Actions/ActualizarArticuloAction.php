<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Events\ArticuloActualizado;
use App\Modules\Inventario\Exceptions\ArticuloDeBajaException;
use App\Modules\Inventario\Exceptions\ArticuloNotFoundException;
use App\Modules\Inventario\Exceptions\CategoriaInactivaException;
use App\Modules\Inventario\Exceptions\CategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\InventarioConcurrencyException;
use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use App\Modules\Inventario\Support\InventarioUniquenessGuard;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Editar datos descriptivos de un artículo (10.1/RF-006).
 *
 * No modifica cantidad, estado, sucursal ni historial de conteos.
 */
final class ActualizarArticuloAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly InventarioUniquenessGuard $uniqueness,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        int $articuloId,
        array $attributes,
        int $expectedVersion,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): ArticuloInventario {
        return DB::transaction(function () use (
            $articuloId,
            $attributes,
            $expectedVersion,
            $actorId,
            $hasGlobalScope,
            $ip,
        ): ArticuloInventario {
            $articulo = ArticuloInventario::query()
                ->whereKey($articuloId)
                ->lockForUpdate()
                ->first();

            if ($articulo === null) {
                throw new ArticuloNotFoundException($articuloId);
            }

            if (! $hasGlobalScope && ! $this->access->puedeAcceder($actorId, $articulo->sucursal_id)) {
                throw new SucursalNoAccesibleException;
            }

            if ((int) $articulo->version !== $expectedVersion) {
                throw new InventarioConcurrencyException('artículo');
            }

            if (EstadoArticulo::esBaja((string) $articulo->estado)) {
                throw new ArticuloDeBajaException;
            }

            $categoriaId = (int) $attributes['categoria_id'];
            $categoria = CategoriaInventario::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->first();

            if ($categoria === null) {
                throw new CategoriaNotFoundException($categoriaId);
            }

            $categoriaCambia = $categoriaId !== (int) $articulo->categoria_id;

            if ($categoriaCambia && ! $categoria->activo) {
                throw new CategoriaInactivaException;
            }

            $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
            $this->uniqueness->assertArticuloNombreAvailable(
                (int) $articulo->sucursal_id,
                $nombre,
                $articulo->id,
            );

            $before = InventarioSnapshot::articulo($articulo);

            $articulo->nombre = $nombre;
            $articulo->categoria_id = $categoria->id;
            $articulo->descripcion = $this->nullableString($attributes['descripcion'] ?? null);
            $articulo->unidad = $this->nullableString($attributes['unidad'] ?? null) ?? 'unidad';
            $articulo->version = (int) $articulo->version + 1;

            try {
                $articulo->save();
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            $articulo->load(['sucursal', 'categoria']);

            event(new ArticuloActualizado(
                articuloId: $articulo->id,
                before: $before,
                after: InventarioSnapshot::articulo($articulo),
                actorId: $actorId,
                ip: $ip,
            ));

            return $articulo->fresh(['sucursal', 'categoria']);
        });
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
