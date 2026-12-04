<?php

namespace App\Modules\Inventario\Actions\MaterialesCategorias;

use App\Modules\Inventario\Events\MaterialCategoriaActualizada;
use App\Modules\Inventario\Exceptions\MaterialCategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Support\MaterialSnapshot;
use App\Modules\Inventario\Support\MaterialUniquenessGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Editar una categoría de materiales (10.2/RF-002).
 */
final class ActualizarCategoriaMaterialAction
{
    public function __construct(private readonly MaterialUniquenessGuard $uniqueness) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        int $categoriaId,
        array $attributes,
        int $expectedVersion,
        ?int $actorId,
        ?string $ip,
    ): MaterialCategoria {
        return DB::transaction(function () use (
            $categoriaId,
            $attributes,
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

            $before = MaterialSnapshot::categoria($categoria);

            if (array_key_exists('nombre', $attributes)) {
                $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
                $this->uniqueness->assertCategoriaNombreAvailable($nombre, $categoria->id);
                $categoria->nombre = $nombre;
            }

            if (array_key_exists('descripcion', $attributes)) {
                $descripcion = trim((string) $attributes['descripcion']);
                $categoria->descripcion = $descripcion === '' ? null : $descripcion;
            }

            $categoria->version = (int) $categoria->version + 1;

            try {
                $categoria->save();
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            event(new MaterialCategoriaActualizada(
                categoriaId: $categoria->id,
                before: $before,
                after: MaterialSnapshot::categoria($categoria),
                actorId: $actorId,
                ip: $ip,
            ));

            return $categoria->refresh();
        });
    }
}
