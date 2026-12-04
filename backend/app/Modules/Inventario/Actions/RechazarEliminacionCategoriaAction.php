<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Exceptions\CategoriaDeleteNotAllowedException;

/**
 * Las categorías no se eliminan (10.1/RF-002, RN-008).
 */
final class RechazarEliminacionCategoriaAction
{
    public function __invoke(int $categoriaId): never
    {
        throw new CategoriaDeleteNotAllowedException;
    }
}
