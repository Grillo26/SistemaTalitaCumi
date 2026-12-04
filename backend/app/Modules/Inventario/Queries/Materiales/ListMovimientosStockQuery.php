<?php

namespace App\Modules\Inventario\Queries\Materiales;

use App\Modules\Inventario\Models\MaterialStockMovimiento;
use App\Modules\Inventario\Support\MaterialBranchScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Movimientos de stock de un material (10.2/RF-005).
 */
final class ListMovimientosStockQuery
{
    public function __construct(
        private readonly GetMaterialQuery $getMaterial,
        private readonly MaterialBranchScope $scope,
    ) {}

    public function __invoke(
        int $materialId,
        int $actorId,
        bool $hasGlobalScope,
        ?int $sucursalId,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        ($this->getMaterial)($materialId, $actorId, $hasGlobalScope);

        if ($sucursalId !== null) {
            $this->scope->assertAcceso($actorId, $sucursalId, $hasGlobalScope);
        }

        $accesibles = $this->scope->accesibles($actorId);

        $query = MaterialStockMovimiento::query()
            ->with(['sucursal', 'usuario'])
            ->where('material_id', $materialId)
            ->whereIn('sucursal_id', $accesibles)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($sucursalId !== null) {
            $query->where('sucursal_id', $sucursalId);
        }

        return $query
            ->paginate(max(1, min($perPage, 50)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }
}
