<?php

namespace App\Modules\Inventario\Actions\MaterialesCategorias;

use App\Modules\Inventario\Events\MaterialCategoriaCreada;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Support\MaterialSnapshot;
use App\Modules\Inventario\Support\MaterialUniquenessGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Crear una categoría de materiales didácticos (10.2/RF-002).
 */
final class CrearCategoriaMaterialAction
{
    public function __construct(private readonly MaterialUniquenessGuard $uniqueness) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(array $attributes, ?int $actorId, ?string $ip): MaterialCategoria
    {
        return DB::transaction(function () use ($attributes, $actorId, $ip): MaterialCategoria {
            $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
            $descripcion = $this->nullableString($attributes['descripcion'] ?? null);

            $this->uniqueness->assertCategoriaNombreAvailable($nombre);

            try {
                $categoria = MaterialCategoria::query()->create([
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'activo' => (bool) ($attributes['activo'] ?? true),
                    'version' => 1,
                ]);
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            event(new MaterialCategoriaCreada(
                categoriaId: $categoria->id,
                snapshot: MaterialSnapshot::categoria($categoria),
                actorId: $actorId,
                ip: $ip,
            ));

            return $categoria->refresh();
        });
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
