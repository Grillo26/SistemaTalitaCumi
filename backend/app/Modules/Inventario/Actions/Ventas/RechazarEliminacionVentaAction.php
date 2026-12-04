<?php

namespace App\Modules\Inventario\Actions\Ventas;

use App\Modules\Inventario\Exceptions\VentaDeleteNotAllowedException;

/**
 * Las ventas no se eliminan (10.3/RN-007).
 */
final class RechazarEliminacionVentaAction
{
    public function __invoke(int $ventaId): never
    {
        throw new VentaDeleteNotAllowedException;
    }
}
