<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Events\CategoriaActualizada;
use App\Modules\Inventario\Exceptions\CategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\InventarioConcurrencyException;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use App\Modules\Inventario\Support\InventarioUniquenessGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Editar una categoría de inventario (10.1/RF-002).
 */
final class ActualizarCategoriaAction
{
    public function __construct(private readonly InventarioUniquenessGuard $uniqueness) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        int $categoriaId,
        array $attributes,
        int $expectedVersion,
        ?int $actorId,
        ?string $ip,
    ): CategoriaInventario {
        return DB::transaction(function () use (
            $categoriaId,
            $attributes,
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

            $before = InventarioSnapshot::categoria($categoria);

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

            event(new CategoriaActualizada(
                categoriaId: $categoria->id,
                before: $before,
                after: InventarioSnapshot::categoria($categoria),
                actorId: $actorId,
                ip: $ip,
            ));

            return $categoria->refresh();
        });
    }
}
