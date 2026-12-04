<?php

namespace App\Modules\Inventario\Actions\MaterialesCategorias;

use App\Modules\Inventario\Exceptions\MaterialCategoriaDeleteNotAllowedException;

/**
 * Las categorías de materiales no se eliminan (10.2/RN-006).
 */
final class RechazarEliminacionCategoriaMaterialAction
{
    public function __invoke(int $categoriaId): never
    {
        throw new MaterialCategoriaDeleteNotAllowedException;
    }
}
