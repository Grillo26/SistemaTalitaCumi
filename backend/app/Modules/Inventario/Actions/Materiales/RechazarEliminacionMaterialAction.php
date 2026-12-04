<?php

namespace App\Modules\Inventario\Actions\Materiales;

use App\Modules\Inventario\Exceptions\MaterialDeleteNotAllowedException;

/**
 * Los materiales no se eliminan (10.2/RN-006).
 */
final class RechazarEliminacionMaterialAction
{
    public function __invoke(int $materialId): never
    {
        throw new MaterialDeleteNotAllowedException;
    }
}
