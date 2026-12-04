<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Models\CategoriaInventario;
use Illuminate\Database\Eloquent\Collection;

/**
 * Listado de categorías de inventario con conteo de artículos (10.1/RF-002).
 */
final class ListCategoriasQuery
{
    /**
     * @return Collection<int, CategoriaInventario>
     */
    public function __invoke(
        ?string $search = null,
        ?string $estado = null,
        string $sort = 'nombre',
        string $direction = 'asc',
    ): Collection {
        $allowedSort = ['nombre', 'activo', 'updated_at'];
        $sort = in_array($sort, $allowedSort, true) ? $sort : 'nombre';
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        return CategoriaInventario::query()
            ->withCount([
                'articulos as articulos_total_count',
                'articulos as articulos_activos_count' => static fn ($query) => $query
                    ->where('estado', '<>', 'de_baja'),
            ])
            ->buscar($search)
            ->estado($estado)
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->get();
    }
}
