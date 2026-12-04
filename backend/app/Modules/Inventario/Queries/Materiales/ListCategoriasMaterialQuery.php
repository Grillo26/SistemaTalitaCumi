<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Models\MaterialCategoria;
use Illuminate\Database\Eloquent\Collection;

/**
 * Listado de categorías de materiales con conteo de materiales (10.2/RF-002).
 */
final class ListCategoriasMaterialQuery
{
    /**
     * @return Collection<int, MaterialCategoria>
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

        return MaterialCategoria::query()
            ->withCount([
                'materiales as materiales_total_count',
                'materiales as materiales_activos_count' => static fn ($query) => $query
                    ->where('activo', true),
            ])
            ->buscar($search)
            ->estado($estado)
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->get();
    }
}
