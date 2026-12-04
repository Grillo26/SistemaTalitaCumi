<?php

namespace App\Modules\Inventario\Queries;

use App\Modules\Inventario\Exceptions\ArticuloNotFoundException;
use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;

/**
 * Ficha de un artículo con validación de alcance (10.1/RF-009, RF-012).
 */
final class GetArticuloQuery
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    public function __invoke(int $articuloId, int $actorId, bool $hasGlobalScope): ArticuloInventario
    {
        $articulo = ArticuloInventario::query()
            ->with(['sucursal', 'categoria'])
            ->find($articuloId);

        if ($articulo === null) {
            throw new ArticuloNotFoundException($articuloId);
        }

        if (! $hasGlobalScope && ! $this->access->puedeAcceder($actorId, $articulo->sucursal_id)) {
            throw new SucursalNoAccesibleException;
        }

        return $articulo;
    }
}
