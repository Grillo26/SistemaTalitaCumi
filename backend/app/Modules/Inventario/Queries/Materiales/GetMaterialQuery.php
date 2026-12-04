<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Support\MaterialBranchScope;

/**
 * Ficha de un material con el stock de las sucursales accesibles.
 */
final class GetMaterialQuery
{
    public function __construct(private readonly MaterialBranchScope $scope) {}

    public function __invoke(int $materialId, int $actorId, bool $hasGlobalScope): MaterialDidactico
    {
        $this->scope->assertTieneAlcance($actorId, $hasGlobalScope);

        $accesibles = $this->scope->accesibles($actorId);

        $material = MaterialDidactico::query()
            ->with(['categoria', 'stocks' => function ($query) use ($accesibles): void {
                $query->whereIn('sucursal_id', $accesibles)->with('sucursal');
            }])
            ->find($materialId);

        if ($material === null) {
            throw new MaterialNotFoundException($materialId);
        }

        return $material;
    }
}
