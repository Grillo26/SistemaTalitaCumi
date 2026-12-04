<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Exceptions\CategoriaNotFoundException;
use App\Modules\Inventario\Models\CategoriaInventario;

/**
 * Ficha de una categoría de inventario (10.1/RF-002).
 */
final class GetCategoriaQuery
{
    public function __invoke(int $categoriaId): CategoriaInventario
    {
        $categoria = CategoriaInventario::query()
            ->withCount([
                'articulos as articulos_total_count',
                'articulos as articulos_activos_count' => static fn ($query) => $query
                    ->where('estado', '<>', 'de_baja'),
            ])
            ->find($categoriaId);

        if ($categoria === null) {
            throw new CategoriaNotFoundException($categoriaId);
        }

        return $categoria;
    }
}
