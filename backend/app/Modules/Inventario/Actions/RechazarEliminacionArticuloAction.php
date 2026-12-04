<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Exceptions\ArticuloDeleteNotAllowedException;

/**
 * Los artículos no se eliminan (10.1/RF-007, RN-005).
 */
final class RechazarEliminacionArticuloAction
{
    public function __invoke(int $articuloId): never
    {
        throw new ArticuloDeleteNotAllowedException;
    }
}
