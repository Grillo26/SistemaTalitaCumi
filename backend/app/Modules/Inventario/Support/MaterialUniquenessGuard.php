<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Exceptions\MaterialCategoriaDuplicadaException;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Exceptions\MaterialDuplicadoException;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use Illuminate\Database\QueryException;

/**
 * Unicidad normalizada del catálogo de materiales (10.2/RF-001, RF-002).
 */
final class MaterialUniquenessGuard
{
    public function assertMaterialNombreAvailable(string $nombre, ?int $ignoreId = null): void
    {
        $candidate = NombreNormalizadoRule::fold($nombre);

        $existing = MaterialDidactico::query()
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('nombre')
            ->map(static fn (string $name): string => NombreNormalizadoRule::fold($name))
            ->all();

        if (in_array($candidate, $existing, true)) {
            throw new MaterialDuplicadoException;
        }
    }

    public function assertCategoriaNombreAvailable(string $nombre, ?int $ignoreId = null): void
    {
        $candidate = NombreNormalizadoRule::fold($nombre);

        $existing = MaterialCategoria::query()
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('nombre')
            ->map(static fn (string $name): string => NombreNormalizadoRule::fold($name))
            ->all();

        if (in_array($candidate, $existing, true)) {
            throw new MaterialCategoriaDuplicadaException;
        }
    }

    public function translateUniqueViolation(QueryException $exception): void
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'material_didactico_nombre_normalizado_uk')) {
            throw new MaterialDuplicadoException;
        }

        if (str_contains($message, 'material_categoria_nombre_normalizado_uk')) {
            throw new MaterialCategoriaDuplicadaException;
        }

        if (str_contains($message, 'material_stock_sucursal_uk')) {
            throw new MaterialConcurrencyException('stock');
        }
    }
}
