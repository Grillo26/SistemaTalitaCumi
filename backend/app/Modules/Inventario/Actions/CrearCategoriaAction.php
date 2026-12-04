<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Events\CategoriaCreada;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use App\Modules\Inventario\Support\InventarioUniquenessGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Crear una categoría de inventario (10.1/RF-002).
 */
final class CrearCategoriaAction
{
    public function __construct(private readonly InventarioUniquenessGuard $uniqueness) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(array $attributes, ?int $actorId, ?string $ip): CategoriaInventario
    {
        return DB::transaction(function () use ($attributes, $actorId, $ip): CategoriaInventario {
            $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
            $descripcion = $this->nullableString($attributes['descripcion'] ?? null);

            $this->uniqueness->assertCategoriaNombreAvailable($nombre);

            try {
                $categoria = CategoriaInventario::query()->create([
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'activo' => (bool) ($attributes['activo'] ?? true),
                    'version' => 1,
                ]);
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            event(new CategoriaCreada(
                categoriaId: $categoria->id,
                snapshot: InventarioSnapshot::categoria($categoria),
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
