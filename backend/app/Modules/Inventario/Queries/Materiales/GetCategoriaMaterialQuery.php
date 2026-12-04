<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Exceptions\MaterialCategoriaNotFoundException;
use App\Modules\Inventario\Models\MaterialCategoria;

/**
 * Ficha de una categoría de materiales (10.2/RF-002).
 */
final class GetCategoriaMaterialQuery
{
    public function __invoke(int $categoriaId): MaterialCategoria
    {
        $categoria = MaterialCategoria::query()
            ->withCount([
                'materiales as materiales_total_count',
                'materiales as materiales_activos_count' => static fn ($query) => $query
                    ->where('activo', true),
            ])
            ->find($categoriaId);

        if ($categoria === null) {
            throw new MaterialCategoriaNotFoundException($categoriaId);
        }

        return $categoria;
    }
}
