<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Exceptions\ArticuloDuplicadoException;
use App\Modules\Inventario\Exceptions\CategoriaDuplicadaException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use Illuminate\Database\QueryException;

/**
 * Unicidad normalizada de artículos y categorías (10.1/RF-001, RF-002).
 */
final class InventarioUniquenessGuard
{
    public function assertArticuloNombreAvailable(
        int $sucursalId,
        string $nombre,
        ?int $ignoreId = null,
    ): void {
        $candidate = NombreNormalizadoRule::fold($nombre);

        $existing = ArticuloInventario::query()
            ->where('sucursal_id', $sucursalId)
            ->where('estado', '<>', 'de_baja')
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('nombre')
            ->map(static fn (string $name): string => NombreNormalizadoRule::fold($name))
            ->all();

        if (in_array($candidate, $existing, true)) {
            throw new ArticuloDuplicadoException;
        }
    }

    public function assertCategoriaNombreAvailable(string $nombre, ?int $ignoreId = null): void
    {
        $candidate = NombreNormalizadoRule::fold($nombre);

        $existing = CategoriaInventario::query()
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('nombre')
            ->map(static fn (string $name): string => NombreNormalizadoRule::fold($name))
            ->all();

        if (in_array($candidate, $existing, true)) {
            throw new CategoriaDuplicadaException;
        }
    }

    public function translateUniqueViolation(QueryException $exception): void
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'inventario_general_sucursal_nombre_uk')) {
            throw new ArticuloDuplicadoException;
        }

        if (str_contains($message, 'inventario_categoria_nombre_normalizado_uk')) {
            throw new CategoriaDuplicadaException;
        }
    }
}
